<?php

namespace App\Services\Catalog;

use App\Models\Organization;
use App\Services\IntelliReply\AiEmbeddingService;
use App\Services\IntelliReply\AiKeyResolver;
use Illuminate\Support\Facades\DB;
use Modules\IntelliReply\Models\Document;
use RuntimeException;

/**
 * Knowledge documents written through the API (policies, terms, FAQs as text). They land in the
 * same knowledge base as uploaded files, so the assistant searches them the same way. A document
 * is known by its title: saving the same title again replaces its text.
 */
class KnowledgeDocuments
{
    public const SOURCE = 'Api';

    public const MAX_CONTENT = 30000;

    public function __construct(
        private readonly AiEmbeddingService $embeddings,
        private readonly AiKeyResolver $keys,
    ) {
    }

    /**
     * @return array{document: Document, result: 'created'|'updated'|'unchanged'}
     *
     * @throws RuntimeException when the organization has no AI key to index the text with
     */
    public function save(int $organizationId, string $title, string $content): array
    {
        $title = trim($title);
        $content = trim((string) preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $content)));
        $document = Document::where('organization_id', $organizationId)->where('title', $title)->first();

        if ($document && $document->status === 'Complete' && trim((string) $document->content) === $content) {
            return ['document' => $document, 'result' => 'unchanged'];
        }

        $organization = Organization::findOrFail($organizationId);
        $metadata = json_decode((string) $organization->metadata, true) ?: [];
        $apiKey = $this->keys->resolveForOrganization($metadata, data_get($metadata, 'ai.key_source', 'auto'), $organizationId)['key'] ?? null;

        if (! $apiKey) {
            throw new RuntimeException('ai_key_missing');
        }

        // Index first, save after: a failure leaves the previous text in place.
        $vectors = [];
        foreach ($this->embeddings->chunk($content) as $chunk) {
            if (trim($chunk) !== '') {
                [$vectors[]] = $this->embeddings->embed($metadata, $apiKey, $chunk);
            }
        }

        $created = $document === null;
        $document ??= new Document(['organization_id' => $organizationId, 'title' => $title]);

        DB::transaction(fn () => $document->forceFill([
            'source' => $created ? self::SOURCE : $document->source,
            'content' => $content,
            'embeddings' => json_encode($vectors),
            'status' => 'Complete',
        ])->save());

        return ['document' => $document, 'result' => $created ? 'created' : 'updated'];
    }

    public function present(Document $document): array
    {
        return [
            'id' => $document->uuid,
            'title' => (string) $document->title,
            'source' => $document->source === self::SOURCE ? 'api' : 'dashboard',
            'characters' => mb_strlen((string) $document->content),
            'updated_at' => $document->updated_at?->toIso8601String(),
        ];
    }
}
