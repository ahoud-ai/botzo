<?php

namespace Modules\IntelliReply\Services;

use App\Helpers\CustomHelper;
use App\Models\Chat;
use App\Models\ChatTicketLog;
use App\Models\Contact;
use App\Models\Organization;
use App\Models\Setting;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\Data\AiChatRequest;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\IntelliReply\AiDisclosureService;
use App\Services\IntelliReply\AiHumanHandoffService;
use App\Services\IntelliReply\HumanRequestService;
use App\Services\IntelliReply\AiKeyResolver;
use App\Services\IntelliReply\AiKnowledgeRetriever;
use App\Services\IntelliReply\AiModelPolicy;
use App\Services\IntelliReply\AiPersonaPromptBuilder;
use App\Services\IntelliReply\AiReplyFallbackService;
use App\Services\IntelliReply\AiReplySafetyGuard;
use App\Services\IntelliReply\AiUsageLimiterService;
use App\Services\IntelliReply\AiUsageLogService;
use App\Services\IntelliReply\AiVoiceTranscriptionService;
use App\Services\IntelliReply\Channels\AiReplyChannel;
use App\Services\IntelliReply\Channels\AiReplyChannels;
use App\Services\WebWidget\WebWidgetAssistantContext;
use App\Services\Whatsapp\WhatsappTokenVault;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Log;

class AIResponseService
{
    public function suggestReply(int $organizationId, Contact $contact, ?array $apiKeyBundle = null): array
    {
        $organizationConfig = $this->getOrganizationConfig($organizationId);
        $apiKeyBundle = is_array($apiKeyBundle)
            ? $apiKeyBundle
            : $this->resolveAiKeyBundle($organizationId, $organizationConfig);
        $apiKey = $apiKeyBundle['key'] ?? null;

        if (!$apiKey) {
            return [
                'success' => false,
                'message' => __('AI assistant is not configured.'),
                'code' => 'AI_KEY_MISSING',
            ];
        }

        $lastCustomerMessage = $this->latestCustomerMessageForSuggestion($organizationId, (int) $contact->id);
        if (!$lastCustomerMessage || trim((string) ($lastCustomerMessage['message'] ?? '')) === '') {
            return [
                'success' => false,
                'message' => __('No recent customer message is available for an AI suggestion.'),
                'code' => 'NO_CUSTOMER_MESSAGE',
            ];
        }

        $closestDocument = $this->findClosestDocumentByQuery($organizationId, (string) $lastCustomerMessage['message']);

        $messages = $this->buildSuggestionPrompt(
            $organizationConfig,
            Organization::where('id', $organizationId)->value('name'),
            $contact,
            ($closestDocument['success'] ?? false) === true ? (string) ($closestDocument['document'] ?? '') : '',
            $this->conversationHistoryForSuggestion($organizationId, (int) $contact->id)
        );

        $text = $this->requestTextCompletion($organizationId, $organizationConfig, $messages, $apiKey, $apiKeyBundle, (int) $contact->id);
        if ($text === null || trim($text) === '') {
            return [
                'success' => false,
                'message' => __('Unable to generate a useful suggestion for this conversation.'),
                'code' => 'SUGGESTION_EMPTY',
            ];
        }

        return [
            'success' => true,
            'text' => trim($text),
        ];
    }

    public function handleAIResponse($chat, $receivedMessage)
    {
        $this->timingStart = microtime(true);
        $this->timing = [];

        // Check organization metadata
        $organizationId = $chat->organization_id;
        $aimodule = CustomHelper::isModuleEnabled('AI Assistant', $organizationId);
        $metadataArray = $this->getOrganizationConfig($organizationId);
        if (empty($metadataArray)) {
            return false;
        }

        $is_ai_active = $metadataArray['ai']['active'] ?? false;
        $enable_ai_to_respond_automatically = $metadataArray['ai']['enable_automatic_responses'] ?? false;
        $chat_ticketing = $metadataArray['tickets']['active'] ?? false;
        $contact = Contact::find($chat->contact_id);
        if (!$contact) {
            return false;
        }

        $ai_assistance_enabled = $contact->ai_assistance_enabled;
        $start_words = $metadataArray['ai']['start_keywords'] ?? "";
        $stop_words = $metadataArray['ai']['stop_keywords'] ?? "";
        
        if($aimodule){
            $lastMessage = $this->peekLastMessage((int) $chat->contact_id);
            if (!$lastMessage) {
                return false;
            }

            // Voice notes are only transcribed after every check below passes, so nothing is sent
            // to the AI provider (or paid for) when the assistant would not reply anyway.
            $isVoiceNote = $lastMessage['type'] === 'audio';
            $receivedMessage = (string) ($lastMessage['message'] ?? '');
            if (!$isVoiceNote && trim($receivedMessage) === '') {
                return false;
            }

            // Start keywords work on text only; stop keywords are checked again after transcription.
            if (!$isVoiceNote) {
                if ($this->containsKeyword($receivedMessage, $stop_words)) {
                    $contact->update(['ai_assistance_enabled' => 0]);
                    return false; // Stop further AI processing
                }

                if ($this->containsKeyword($receivedMessage, $start_words)) {
                    $ai_assistance_enabled = 1;
                    $contact->update(['ai_assistance_enabled' => $ai_assistance_enabled]);
                }
            }

                // Verify if the user has enabled automatic AI responses and
                // ensure that the AI response feature is currently inactive for this user

                if($enable_ai_to_respond_automatically && !$ai_assistance_enabled){
                    if ($chat_ticketing) {
                        // Define the parameters with which the AI should respond if ticketing workflows have been enabled
                        // Retrieve the most recent chat ticket log for the contact
                        $chatTicketLog = ChatTicketLog::where('contact_id', $chat->contact_id)
                            ->where(function($query) {
                                $query->where('description', 'Conversation was opened')
                                    ->orWhere('description', 'Conversation was moved from closed to open');
                            })
                            ->orderBy('id', 'desc')
                            ->first();

                        // Count the number of outbound chats created after the last chat ticket log
                        if ($chatTicketLog) {
                            $outboundChatsCount = Chat::where('contact_id', $chat->contact_id)
                                ->where('created_at', '>', $chatTicketLog->created_at)
                                ->where('type', 'outbound')
                                ->count();
                        } else {
                            // Handle the case where no chat ticket log exists
                            $outboundChatsCount = 0;
                        }

                        // If no outbound chats are found, enable AI assistance for the contact
                        if ($outboundChatsCount == 0) {
                            $ai_assistance_enabled = 1;
                            Contact::where('id', $chat->contact_id)
                                ->update(['ai_assistance_enabled' => $ai_assistance_enabled]);
                        }
                    } else {
                        //Define the parameters with which the AI should respond if ticketing workflows have not been enabled
                        //Check if the user has other previous messages during the last 24 hours
                        // Replies are debounced, so ignore the current burst of messages when counting.
                        $burstStart = now()->subSeconds((int) config('auto_replies.burst_window_seconds', 120));
                        $inboundChatsCount = Chat::where('contact_id', $chat->contact_id)
                            ->where('type', 'inbound')
                            ->where('created_at', '>', now()->subDay())
                            ->where('created_at', '<', $burstStart)
                            ->count();

                        // No earlier messages in the last day: a new conversation, so enable AI assistance for the contact
                        if ($inboundChatsCount === 0) {
                            $ai_assistance_enabled = 1;
                            Contact::where('id', $chat->contact_id)
                                ->update(['ai_assistance_enabled' => $ai_assistance_enabled]);
                        }
                    }
                }

                // The customer asked for a person and nobody has dealt with that yet: the assistant stays out.
                if (app(HumanRequestService::class)->blocksAssistant($contact)) {
                    Log::channel('intellireply')->info('intellireply.reply.skipped', [
                        'organization_id' => $organizationId,
                        'contact_id' => $chat->contact_id,
                        'reason' => 'open_human_request',
                    ]);

                    return false;
                }

                // Staying silent must be explainable from the AI log.
                if (!$is_ai_active || !$ai_assistance_enabled) {
                    Log::channel('intellireply')->info('intellireply.reply.skipped', [
                        'organization_id' => $organizationId,
                        'contact_id' => $chat->contact_id,
                        'reason' => !$is_ai_active ? 'assistant_inactive' : 'contact_not_enabled',
                    ]);
                }

                // Check if AI is active and automatic responses are enabled
                if ($is_ai_active && $ai_assistance_enabled) {
                    $usageLimiter = app(AiUsageLimiterService::class);
                    $apiKeyBundle = $this->resolveAiKeyBundle($organizationId, $metadataArray);
                    $apiKey = $apiKeyBundle['key'] ?? null;
                    $keySource = $apiKeyBundle['source'] ?? null;
                    if (!$apiKey) {
                        Log::channel('intellireply')->warning('intellireply.chat.request_failed', [
                            'organization_id' => $organizationId,
                            'contact_id' => $chat->contact_id,
                            'error_code' => 'AI_KEY_MISSING',
                            'key_source' => $keySource,
                        ]);
                        return false;
                    }

                    $expectsAudioResponse = $isVoiceNote
                        && data_get($metadataArray, 'ai.allow_audio_response', false);

                    if ($expectsAudioResponse && !$usageLimiter->canUseAudio($organizationId, $keySource)) {
                        Log::channel('intellireply')->warning('intellireply.limit.reached', [
                            'organization_id' => $organizationId,
                            'contact_id' => $chat->contact_id,
                            'error_code' => 'AI_LIMIT_REACHED',
                            'message_type' => 'audio',
                            'key_source' => $keySource,
                        ]);
                        return false;
                    }

                    if (!$expectsAudioResponse && !$usageLimiter->canUseText($organizationId, $keySource)) {
                        Log::channel('intellireply')->warning('intellireply.limit.reached', [
                            'organization_id' => $organizationId,
                            'contact_id' => $chat->contact_id,
                            'error_code' => 'AI_LIMIT_REACHED',
                            'message_type' => 'text',
                            'key_source' => $keySource,
                        ]);
                        return false;
                    }

                    $safetyGuard = app(AiReplySafetyGuard::class);
                    if (!$safetyGuard->allowsReplyToContact((int) $organizationId, (int) $contact->id)) {
                        Log::channel('intellireply')->warning('intellireply.limit.reached', [
                            'organization_id' => $organizationId,
                            'contact_id' => $chat->contact_id,
                            'error_code' => 'AI_CONTACT_HOURLY_LIMIT',
                        ]);
                        return false;
                    }

                    if ($isVoiceNote) {
                        $voice = $this->transcribeVoiceNote($lastMessage['chat'], (int) $organizationId, $metadataArray, $apiKey, $keySource);
                        if ($voice['status'] !== AiVoiceTranscriptionService::STATUS_OK) {
                            // Never go silent on a voice note: ask the customer to type (or send a shorter note).
                            $tooLong = $voice['status'] === AiVoiceTranscriptionService::STATUS_TOO_LONG;

                            return app(AiReplyFallbackService::class)->askToType(
                                $contact,
                                (string) config($tooLong ? 'intellireply.voice.too_long_text' : 'intellireply.voice.not_understood_text', ''),
                                'voice_'.$voice['status']
                            );
                        }
                        $receivedMessage = (string) $voice['text'];

                        if ($this->containsKeyword($receivedMessage, $stop_words)) {
                            $contact->update(['ai_assistance_enabled' => 0]);
                            return false;
                        }

                        // A spoken request for a person counts like a written one.
                        if (app(AiHumanHandoffService::class)->handleTranscribedRequest($chat, $receivedMessage)) {
                            return true;
                        }
                    }

                    // Documents are optional: without a match the assistant answers from the persona
                    // and hands the chat to the team when it cannot answer.
                    $this->timing['prepare_ms'] = $this->elapsed();
                    $stepStart = microtime(true);
                    $closestDocument = $this->findClosestDocumentByQuery($organizationId, $receivedMessage);
                    $documentation = ($closestDocument['success'] ?? false) === true ? (string) ($closestDocument['document'] ?? '') : null;
                    $context = $this->buildReplyContext($chat, $metadataArray, (int) $organizationId, $documentation);
                    $this->timing['knowledge_ms'] = $this->elapsed($stepStart);

                    // Pass the context and received message to the chat method
                    $stepStart = microtime(true);
                    try {
                        $res = $this->chat($organizationId, $lastMessage['type'], $context, $apiKeyBundle);
                    } catch (\Throwable $exception) {
                        report($exception);
                        $res = null;
                    }
                    $this->timing['model_ms'] = $this->elapsed($stepStart);

                    // The model failed, timed out or returned nothing: apologize and hand over instead of going silent.
                    if (!$res || trim((string) ($res['text'] ?? '')) === '') {
                        return app(AiReplyFallbackService::class)->handle($contact, 'model_unavailable');
                    }

                    $isHandoff = app(AiPersonaPromptBuilder::class)->asksForHandoff((string) $res['text']);
                    app(AiUsageLogService::class)->record(
                        (int) $organizationId,
                        (int) $contact->id,
                        AiUsageLogService::PURPOSE_AUTO_REPLY,
                        $isHandoff ? 'handoff' : 'replied',
                        (array) ($res['usage'] ?? []),
                        $keySource
                    );

                    if ($isHandoff) {
                        $expectsAudioResponse
                            ? $usageLimiter->consumeAudio($organizationId, $keySource)
                            : $usageLimiter->consumeText($organizationId, $keySource);
                        Log::channel('intellireply')->info('intellireply.knowledge_gap.handoff', [
                            'organization_id' => $organizationId,
                            'contact_id' => $contact->id,
                            'had_documentation' => $documentation !== null,
                        ]);

                        return app(AiReplyFallbackService::class)->handOff(
                            $contact,
                            (string) (data_get($metadataArray, 'ai.unknown_answer_text') ?: config('intellireply.unknown_answer.text', '')),
                            HumanRequestService::teamWaitMinutes($metadataArray) ?? (int) config('intellireply.unknown_answer.pause_minutes', 720),
                            'ai_knowledge_gap'
                        );
                    }

                    if ($res) {
                        $stepStart = microtime(true);
                        $channel = $this->replyChannel($contact);

                        // Bot disclosure, once per conversation (WhatsApp policy for AI replies).
                        $disclosureService = app(AiDisclosureService::class);
                        $disclosure = $disclosureService->pendingFor(
                            (int) $organizationId,
                            (int) $contact->id,
                            $metadataArray,
                            Organization::where('id', $organizationId)->value('name')
                        );

                        // A voice note gets a voice message back when the organization turned audio responses on;
                        // if that is not possible the same reply goes out as text.
                        $sentAsVoice = false;
                        if ($expectsAudioResponse) {
                            if ($disclosure !== null && $channel->sendText($contact, $disclosure)) {
                                $disclosureService->markDisclosed((int) $organizationId, (int) $contact->id);
                                $disclosure = null;
                            }

                            $sentAsVoice = $channel->sendVoice($contact, $metadataArray, $apiKey, $keySource, (string) $res['text']);
                        }

                        if (!$sentAsVoice) {
                            $reply = $disclosure !== null ? $disclosure."\n\n".$res['text'] : $res['text'];
                            $sent = $channel->sendText($contact, $reply);
                            if ($disclosure !== null && $sent) {
                                $disclosureService->markDisclosed((int) $organizationId, (int) $contact->id);
                            }
                        }

                        $sentAsVoice
                            ? $usageLimiter->consumeAudio($organizationId, $keySource)
                            : $usageLimiter->consumeText($organizationId, $keySource);
                        $safetyGuard->recordReplyToContact((int) $organizationId, (int) $contact->id);
                        $this->timing['send_ms'] = $this->elapsed($stepStart);
                        $this->logTiming((int) $organizationId, (int) $contact->id, $res, $documentation !== null, $sentAsVoice);
                        return true; // Indicates that an AI response was sent
                    }
                }
            //}
        }

        return false; // Indicates that no AI response was sent
    }

    /** @var array<string, int> per-step milliseconds of the reply being built */
    private array $timing = [];

    private float $timingStart = 0.0;

    private function elapsed(?float $since = null): int
    {
        return (int) round((microtime(true) - ($since ?? $this->timingStart)) * 1000);
    }

    /**
     * One line per reply with where the time went (settings and checks, knowledge search, the model,
     * sending), so slow replies can be traced to a step. No message text is logged.
     */
    private function logTiming(int $organizationId, int $contactId, array $res, bool $hadDocumentation, bool $voice): void
    {
        $usage = (array) ($res['usage'] ?? []);

        Log::channel('intellireply')->info('intellireply.reply.timing', $this->timing + [
            'total_ms' => $this->elapsed(),
            'organization_id' => $organizationId,
            'contact_id' => $contactId,
            'had_documentation' => $hadDocumentation,
            'voice' => $voice,
            'prompt_tokens' => $usage['prompt_tokens'] ?? $usage['input_tokens'] ?? null,
            'completion_tokens' => $usage['completion_tokens'] ?? $usage['output_tokens'] ?? null,
        ]);
        \App\Support\ServerTiming::add('ai', (float) ($this->timing['model_ms'] ?? 0));
    }

    public function chat($organizationId, $type, $context, ?array $apiKeyBundle = null)
    {
        $organizationConfig = $this->getOrganizationConfig($organizationId);
        $apiKeyBundle = is_array($apiKeyBundle)
            ? $apiKeyBundle
            : $this->resolveAiKeyBundle($organizationId, $organizationConfig);
        $apiKey = $apiKeyBundle['key'] ?? null;
        if (!$apiKey) {
            Log::channel('intellireply')->warning('intellireply.chat.request_failed', [
                'organization_id' => $organizationId,
                'error_code' => 'AI_KEY_MISSING',
                'key_source' => $apiKeyBundle['source'] ?? null,
            ]);
            return null;
        }

        $model = app(AiModelPolicy::class)->modelFor((string) data_get($organizationConfig, 'ai.model', 'gpt-4o-mini'), $apiKeyBundle['source'] ?? null);
        $timeout = max(5, (int) config('intellireply.request_timeout_seconds', 20));

        try {
            $result = app(AiProviderManager::class)
                ->chat(data_get($organizationConfig, 'ai.provider'), $apiKey)
                ->chat(new AiChatRequest(
                    model: $model,
                    messages: $context,
                    maxTokens: app(AiReplySafetyGuard::class)->maxOutputTokens((int) data_get($organizationConfig, 'ai.max_tokens', 512)),
                    temperature: (float) data_get($organizationConfig, 'ai.temperature', 0.7),
                    timeoutSeconds: $timeout,
                ));
        } catch (AiProviderException $exception) {
            Log::channel('intellireply')->warning('intellireply.chat.request_failed', [
                'organization_id' => $organizationId,
                'error_code' => 'AI_PROVIDER_REQUEST_FAILED',
                'status' => $exception->status,
                'provider_error' => $exception->errorCode,
                'key_source' => $apiKeyBundle['source'] ?? null,
            ]);
            return null;
        }

        return [
            'type' => $result->hasAudio() ? 'audio' : 'text',
            'text' => $result->text,
            'audio' => [
                'id' => $result->audioId,
                'data' => $result->audioData,
                'transcript' => $result->text,
            ],
            'usage' => [
                'provider' => $result->provider,
                'model' => $result->model,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
            ],
        ];
    }

    private function latestCustomerMessageForSuggestion(int $organizationId, int $contactId): ?array
    {
        $chat = Chat::query()
            ->where('organization_id', $organizationId)
            ->where('contact_id', $contactId)
            ->where('type', 'inbound')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->first();

        if (!$chat) {
            return null;
        }

        $metadata = json_decode($chat->metadata, true);
        if (!is_array($metadata)) {
            return null;
        }

        $text = $this->chatTextFromMetadata($metadata);
        if ($text !== '') {
            return [
                'type' => 'text',
                'message' => $text,
            ];
        }

        if (($metadata['type'] ?? null) === 'audio') {
            $organizationConfig = $this->getOrganizationConfig($organizationId);
            $keyBundle = $this->resolveAiKeyBundle($organizationId, $organizationConfig);
            $apiKey = $keyBundle['key'] ?? null;
            $voice = $apiKey ? $this->transcribeVoiceNote($chat, $organizationId, $organizationConfig, $apiKey, $keyBundle['source'] ?? null) : null;

            if (($voice['status'] ?? null) === AiVoiceTranscriptionService::STATUS_OK) {
                return [
                    'type' => 'audio',
                    'message' => (string) $voice['text'],
                ];
            }
        }

        return null;
    }

    private function conversationHistoryForSuggestion(int $organizationId, int $contactId): array
    {
        return Chat::query()
            ->where('organization_id', $organizationId)
            ->where('contact_id', $contactId)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->take(10)
            ->get()
            ->reverse()
            ->map(function (Chat $chat) {
                $metadata = json_decode($chat->metadata, true);
                if (!is_array($metadata)) {
                    return null;
                }

                $text = $this->chatTextFromMetadata($metadata);
                if ($text === '') {
                    return null;
                }

                return [
                    'role' => $chat->type === 'outbound' ? 'agent' : 'customer',
                    'message' => $text,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function chatTextFromMetadata(array $metadata): string
    {
        $type = (string) ($metadata['type'] ?? '');
        if ($type === 'text') {
            return trim((string) data_get($metadata, 'text.body', ''));
        }

        if ($type === 'button') {
            return trim((string) data_get($metadata, 'button.payload', ''));
        }

        if ($type === 'audio') {
            return (string) app(AiVoiceTranscriptionService::class)->storedTranscript($metadata);
        }

        if ($type === 'interactive') {
            $interactiveType = (string) data_get($metadata, 'interactive.type', '');
            if ($interactiveType === 'button_reply') {
                return trim((string) data_get($metadata, 'interactive.button_reply.title', ''));
            }

            if ($interactiveType === 'list_reply') {
                return trim((string) data_get($metadata, 'interactive.list_reply.title', ''));
            }
        }

        return '';
    }

    private function buildSuggestionPrompt(array $organizationConfig, ?string $organizationName, Contact $contact, string $document, array $history): array
    {
        $conversation = collect($history)
            ->map(fn (array $line) => strtoupper((string) $line['role']).': '.(string) $line['message'])
            ->implode("\n");

        $customerName = trim((string) ($contact->full_name ?: $contact->first_name ?: $contact->phone ?: __('customer')));

        return [
            [
                'role' => 'system',
                'content' => app(AiPersonaPromptBuilder::class)->suggestionSystemPrompt($organizationConfig, $organizationName),
            ],
            [
                'role' => 'user',
                'content' => "Customer: {$customerName}\n\nDocumentation:\n"
                    .(trim($document) !== '' ? mb_substr($document, 0, 8000) : 'No documents were provided.')
                    ."\n\nRecent conversation:\n"
                    .($conversation !== '' ? $conversation : 'No previous text messages.')
                    ."\n\nDraft the next reply for the agent to review.",
            ],
        ];
    }

    private function requestTextCompletion(int $organizationId, array $organizationConfig, array $messages, string $apiKey, array $apiKeyBundle, ?int $contactId = null): ?string
    {
        try {
            $result = app(AiProviderManager::class)
                ->chat(data_get($organizationConfig, 'ai.provider'), $apiKey)
                ->chat(new AiChatRequest(
                    model: app(AiModelPolicy::class)->modelFor((string) data_get($organizationConfig, 'ai.model', 'gpt-4o-mini'), $apiKeyBundle['source'] ?? null),
                    messages: $messages,
                    maxTokens: app(AiReplySafetyGuard::class)->maxOutputTokens((int) data_get($organizationConfig, 'ai.max_tokens', 512)),
                    temperature: (float) data_get($organizationConfig, 'ai.temperature', 0.7),
                    timeoutSeconds: 30,
                ));
        } catch (AiProviderException $exception) {
            Log::channel('intellireply')->warning('intellireply.chat_suggestion.request_failed', [
                'organization_id' => $organizationId,
                'error_code' => 'AI_PROVIDER_REQUEST_FAILED',
                'status' => $exception->status,
                'key_source' => $apiKeyBundle['source'] ?? null,
            ]);

            return null;
        }

        app(AiUsageLogService::class)->record($organizationId, $contactId, AiUsageLogService::PURPOSE_SUGGESTION, 'drafted', [
            'provider' => $result->provider,
            'model' => $result->model,
            'input_tokens' => $result->inputTokens,
            'output_tokens' => $result->outputTokens,
        ], $apiKeyBundle['source'] ?? null);

        return trim($result->text) !== '' ? trim($result->text) : null;
    }




    /**
     * The contact's latest message without any paid processing: text is returned as is,
     * a voice note is returned with its chat so it can be transcribed later.
     *
     * @return array{type:string,message?:string,chat?:Chat}|null
     */
    protected function peekLastMessage(int $contactId): ?array
    {
        $chat = Chat::where('contact_id', $contactId)
            ->orderBy('created_at', 'desc')
            ->first();
        if (!$chat) {
            return null;
        }

        $metadata = json_decode($chat->metadata, true);
        if (!is_array($metadata) || !isset($metadata['type'])) {
            return null;
        }

        if ($metadata['type'] === 'text') {
            return [
                'type' => 'text',
                'message' => $this->recentCustomerText($contactId) ?: ($metadata['text']['body'] ?? null),
            ];
        }

        if ($metadata['type'] === 'button') {
            return [
                'type' => 'text',
                'message' => $metadata['button']['payload'] ?? null,
            ];
        }

        if ($metadata['type'] === 'audio') {
            return [
                'type' => 'audio',
                'chat' => $chat,
            ];
        }

        return null;
    }


    /**
     * @return array{status:string,text:?string,model:?string,cached:bool}
     */
    protected function transcribeVoiceNote(Chat $voiceChat, int $organizationId, array $organizationMetadata, string $apiKey, ?string $keySource = null): array
    {
        return app(AiVoiceTranscriptionService::class)->transcribe(
            $voiceChat,
            $organizationMetadata,
            Organization::where('id', $organizationId)->value('name'),
            $apiKey,
            $keySource
        );
    }

    private function containsKeyword(string $text, ?string $keywords): bool
    {
        foreach (array_map('trim', explode(',', (string) $keywords)) as $keyword) {
            if ($keyword !== '' && stripos($text, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    private function buildReplyContext(Chat $chat, array $metadataArray, int $organizationId, ?string $documentation): array
    {
        $context = [[
            'role' => 'system',
            'content' => app(AiPersonaPromptBuilder::class)->replySystemPrompt(
                $metadataArray,
                Organization::where('id', $organizationId)->value('name'),
                $documentation
            ),
        ]];

        // Website visitors: the page they are on, the pages the assistant may open, the pricing card.
        $contact = Contact::find($chat->contact_id);
        $widgetInstructions = $contact ? app(WebWidgetAssistantContext::class)->instructions($contact) : null;
        if ($widgetInstructions !== null) {
            $context[] = ['role' => 'system', 'content' => $widgetInstructions];
        }

        // The last 10 messages, oldest first; voice notes take part through their transcript.
        $messages = Chat::where('contact_id', $chat->contact_id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->reverse();

        foreach ($messages as $message) {
            $metadata = json_decode((string) $message->metadata, true);
            $content = is_array($metadata) ? $this->chatTextFromMetadata($metadata) : '';

            if ($content !== '') {
                $context[] = [
                    'role' => $message->type === 'outbound' ? 'assistant' : 'user',
                    'content' => $content,
                ];
            }
        }

        return $context;
    }


    /**
     * The customer's trailing text messages since our last reply (replies are debounced,
     * so "hi" + "how much is X?" must be answered together).
     */
    private function recentCustomerText(int $contactId): string
    {
        $lines = [];

        foreach (Chat::where('contact_id', $contactId)->orderByDesc('id')->take(5)->get(['type', 'metadata']) as $recent) {
            $recentMetadata = json_decode((string) $recent->metadata, true);
            if ($recent->type !== 'inbound' || ($recentMetadata['type'] ?? null) !== 'text') {
                break;
            }

            array_unshift($lines, trim((string) data_get($recentMetadata, 'text.body', '')));
        }

        return trim(implode("\n", array_filter($lines)));
    }




    protected function findClosestDocumentByQuery($organizationId, $query){
        $organizationConfig = $this->getOrganizationConfig($organizationId);
        $apiKeyBundle = $this->resolveAiKeyBundle($organizationId, $organizationConfig);
        $knowledge = app(AiKnowledgeRetriever::class)->retrieve((int) $organizationId, $organizationConfig, $apiKeyBundle['key'] ?? null, (string) $query);

        return [
            'success' => $knowledge !== null,
            'document' => $knowledge,
        ];
    }



    /**
     * The channel the contact's automatic replies go out on.
     */
    protected function replyChannel(Contact $contact): AiReplyChannel
    {
        return AiReplyChannels::for($contact, fn () => $this->initializeWhatsappService((int) $contact->organization_id));
    }

    protected function initializeWhatsappService($organizationId)
    {
        $config = $this->getOrganizationConfig($organizationId);
        $accessToken = (new WhatsappTokenVault())->resolveTokenFromMetadata($config);
        $apiVersion = Setting::where('key', 'graph_api_version')->value('value')
            ?: config('graph.api_version', 'v21.0');
        $appId = $config['whatsapp']['app_id'] ?? null;
        $phoneNumberId = $config['whatsapp']['phone_number_id'] ?? null;
        $wabaId = $config['whatsapp']['waba_id'] ?? null;

        return new WhatsappService($accessToken, $apiVersion, $appId, $phoneNumberId, $wabaId, $organizationId);
    }

    private function getOrganizationConfig(int $organizationId): array
    {
        $metadata = Organization::where('id', $organizationId)->value('metadata');
        $decoded = $metadata ? json_decode($metadata, true) : [];
        return is_array($decoded) ? $decoded : [];
    }

    private function resolveAiKeyBundle(int $organizationId, array $organizationConfig): array
    {
        return app(AiKeyResolver::class)->resolveForOrganization(
            $organizationConfig,
            data_get($organizationConfig, 'ai.key_source', 'auto'),
            $organizationId
        );
    }







}
