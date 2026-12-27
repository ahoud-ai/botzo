<?php

return [
    // AI providers by name. Chat and embeddings are resolved separately because not every
    // chat provider offers embeddings (knowledge-base search can stay on OpenAI).
    'providers' => [
        'openai' => App\Services\Ai\Providers\OpenAiProvider::class,
    ],
    'default_chat_provider' => env('INTELLIREPLY_CHAT_PROVIDER', 'openai'),
    'default_embedding_provider' => env('INTELLIREPLY_EMBEDDING_PROVIDER', 'openai'),

    // The preferred embedding model for new organizations.
    'default_embedding_model' => env('INTELLIREPLY_DEFAULT_EMBEDDING_MODEL', 'text-embedding-3-small'),

    // Allowlist of embedding models used by IntelliReply.
    'embedding_models' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('INTELLIREPLY_EMBEDDING_MODELS', 'text-embedding-3-small,text-embedding-3-large'))
    ))),

    // Ordered fallback chain when model access is restricted.
    'embedding_model_fallbacks' => [
        'text-embedding-3-small' => ['text-embedding-3-large'],
        'text-embedding-3-large' => ['text-embedding-3-small'],
    ],

    // Bot disclosure, sent once at the start of each conversation before the first AI reply.
    // Models organizations may use on Botzo's own key: Botzo pays for these replies, and a large model
    // can cost more than the plan. With its own key, an organization picks any model.
    'platform_key' => [
        'models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('INTELLIREPLY_PLATFORM_KEY_MODELS', 'gpt-4o-mini,gpt-4.1-mini,gpt-4.1-nano,gpt-5.4-nano'))
        ))),
        'fallback_model' => env('INTELLIREPLY_PLATFORM_KEY_FALLBACK_MODEL', 'gpt-4.1-mini'),
    ],

    // Each organization can override the text from the AI settings page. {business} = organization name.
    'disclosure' => [
        'default_text' => env('INTELLIREPLY_DISCLOSURE_TEXT', 'مرحباً 👋 أنا المساعد الآلي لـ {business}. لو حابب تتكلم مع حد من فريقنا اكتب «موظف» في أي وقت.'),
        'conversation_hours' => (int) env('INTELLIREPLY_DISCLOSURE_CONVERSATION_HOURS', 24),
    ],

    // A customer asking for a person (e.g. "موظف") pauses automatic replies and hands the chat to the team.
    // A website visitor writes while the assistant is switched off: said once, and the team is told.
    'assistant_off' => [
        'text' => env('INTELLIREPLY_ASSISTANT_OFF_TEXT', 'وصلتنا رسالتك، وفريقنا هيرد عليك هنا.'),
    ],

    'handoff' => [
        'keywords' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('INTELLIREPLY_HANDOFF_KEYWORDS', 'موظف,انسان,بشري,مندوب,ممثل خدمة,خدمة العملاء,agent,human,customer service'))
        ))),
        'confirmation_text' => env('INTELLIREPLY_HANDOFF_CONFIRMATION_TEXT', 'تمام، حوّلنا محادثتك لأحد أعضاء فريقنا وهيرد عليك في أقرب وقت.'),
        'pause_minutes' => (int) env('INTELLIREPLY_HANDOFF_PAUSE_MINUTES', 720),
    ],

    // When the AI model fails or times out: apologize once, hand the chat to the team, and pause briefly.
    // Knowledge retrieval: manual FAQ plus the most relevant document chunks.
    'retrieval' => [
        'top_k' => (int) env('INTELLIREPLY_RETRIEVAL_TOP_K', 4),
        'min_similarity' => (float) env('INTELLIREPLY_RETRIEVAL_MIN_SIMILARITY', 0.25),
        'max_context_chars' => (int) env('INTELLIREPLY_RETRIEVAL_MAX_CONTEXT_CHARS', 6000),
        'faq_inline_chars' => (int) env('INTELLIREPLY_FAQ_INLINE_CHARS', 4000),
        'faq_top_k' => (int) env('INTELLIREPLY_FAQ_TOP_K', 5),
        'faq_min_similarity' => (float) env('INTELLIREPLY_FAQ_MIN_SIMILARITY', 0.35),
        // Botzo's own site assistant (Mochi on botzo.net) reads every document in full, not the
        // closest excerpts. Voice calls keep the excerpts. Customers' assistants are not affected.
        'site_whole_knowledge' => (bool) env('INTELLIREPLY_SITE_WHOLE_KNOWLEDGE', true),
        'site_whole_knowledge_max_chars' => (int) env('INTELLIREPLY_SITE_WHOLE_KNOWLEDGE_MAX_CHARS', 60000),
    ],

    // The model could not answer from the business information: hand the chat to the team.
    'unknown_answer' => [
        'text' => env('INTELLIREPLY_UNKNOWN_ANSWER_TEXT', 'سؤالك محتاج حد من فريقنا. حوّلنا محادثتك لزميل وهيرد عليك في أقرب وقت.'),
        'pause_minutes' => (int) env('INTELLIREPLY_UNKNOWN_ANSWER_PAUSE_MINUTES', 720),
    ],

    'fallback' => [
        'text' => env('INTELLIREPLY_FALLBACK_TEXT', 'عذراً، الرد الآلي غير متاح حالياً. وصلتنا رسالتك وفريقنا هيرد عليك في أقرب وقت.'),
        'cooldown_minutes' => (int) env('INTELLIREPLY_FALLBACK_COOLDOWN_MINUTES', 30),
        'pause_minutes' => (int) env('INTELLIREPLY_FALLBACK_PAUSE_MINUTES', 15),
    ],

    // Give up on the model after this many seconds (voice replies get 15 seconds more).
    'request_timeout_seconds' => (int) env('INTELLIREPLY_REQUEST_TIMEOUT_SECONDS', 20),

    // After a team member replies, automatic replies to that customer pause for this long, then resume. 0 disables.
    'human_takeover_minutes' => (int) env('INTELLIREPLY_HUMAN_TAKEOVER_MINUTES', 60),

    // Always-on cost and loop protection, independent of plan billing settings.
    'safety' => [
        // Hard ceiling for completion tokens, whatever an organization saved in its settings.
        'max_output_tokens' => (int) env('INTELLIREPLY_MAX_OUTPUT_TOKENS', 1024),
        // Automatic AI replies to one contact per rolling hour; stops bot-to-bot loops. 0 disables the cap.
        'max_replies_per_contact_per_hour' => (int) env('INTELLIREPLY_MAX_REPLIES_PER_CONTACT_PER_HOUR', 15),
    ],

    // Speech-to-text for customer voice notes; the model is configured here, not in code.
    'transcription' => [
        'model' => env('INTELLIREPLY_TRANSCRIPTION_MODEL', env('INTELLIREPLY_DEFAULT_TRANSCRIPTION_MODEL', 'gpt-4o-mini-transcribe')),
        'fallback_models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('INTELLIREPLY_TRANSCRIPTION_FALLBACK_MODELS', 'whisper-1'))
        ))),
        'timeout_seconds' => (int) env('INTELLIREPLY_TRANSCRIPTION_TIMEOUT_SECONDS', 30),
        // Shorter transcripts are treated as "not understood" (noise, a cough, an empty note).
        'min_characters' => (int) env('INTELLIREPLY_TRANSCRIPTION_MIN_CHARACTERS', 2),
        // Longer notes are not transcribed; the customer is asked to type or send a shorter one. 0 disables the cap.
        'max_seconds' => (int) env('INTELLIREPLY_VOICE_MAX_SECONDS', 120),
        // Used to estimate the length of formats whose duration cannot be read from the file.
        'fallback_bitrate_kbps' => (int) env('INTELLIREPLY_VOICE_FALLBACK_BITRATE_KBPS', 64),
        // USD per audio minute, for the cost recorded in ai_usage_logs. Check the provider's price list before billing on it.
        'price_per_minute_usd' => [
            'gpt-4o-mini-transcribe' => (float) env('INTELLIREPLY_PRICE_PER_MINUTE_GPT_4O_MINI_TRANSCRIBE', 0.003),
            'gpt-4o-transcribe' => (float) env('INTELLIREPLY_PRICE_PER_MINUTE_GPT_4O_TRANSCRIBE', 0.006),
            'whisper-1' => (float) env('INTELLIREPLY_PRICE_PER_MINUTE_WHISPER_1', 0.006),
        ],
    ],

    // Spoken replies: when a customer sends a voice note and the organization turned audio
    // responses on, the text reply is also sent as a WhatsApp voice message (Ogg/Opus).
    'speech' => [
        'model' => env('INTELLIREPLY_SPEECH_MODEL', 'gpt-4o-mini-tts'),
        'default_voice' => env('INTELLIREPLY_SPEECH_VOICE', 'alloy'),
        // Longer replies are sent as text: a long voice message is hard to follow and costs more.
        'max_characters' => (int) env('INTELLIREPLY_SPEECH_MAX_CHARACTERS', 600),
        'timeout_seconds' => (int) env('INTELLIREPLY_SPEECH_TIMEOUT_SECONDS', 30),
        // USD per minute of generated audio, for the cost in ai_usage_logs. Check the provider's price list.
        'price_per_minute_usd' => [
            'gpt-4o-mini-tts' => (float) env('INTELLIREPLY_PRICE_PER_MINUTE_GPT_4O_MINI_TTS', 0.015),
        ],
    ],

    // Sent instead of silence when a voice note cannot be used. Asking again is limited per contact.
    'voice' => [
        'not_understood_text' => env('INTELLIREPLY_VOICE_NOT_UNDERSTOOD_TEXT', 'معلش، ما قدرتش أفهم الفويس. ممكن تكتب سؤالك؟'),
        'too_long_text' => env('INTELLIREPLY_VOICE_TOO_LONG_TEXT', 'الفويس أطول من دقيقتين. ممكن تكتب سؤالك أو تبعت فويس أقصر؟'),
        'retry_cooldown_minutes' => (int) env('INTELLIREPLY_VOICE_RETRY_COOLDOWN_MINUTES', 10),
    ],
];
