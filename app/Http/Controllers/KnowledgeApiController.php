<?php

namespace App\Http\Controllers;

use App\Models\OrganizationApiKey;
use App\Services\Catalog\KnowledgeDocuments;
use App\Services\IntelliReply\AiEmbeddingService;
use App\Support\DeveloperApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Modules\IntelliReply\Models\Document;
use RuntimeException;
use Throwable;

/**
 * The knowledge API: policies, terms and other text the assistant answers from, kept in sync from
 * the organization's system. The same documents show in the dashboard's knowledge base.
 */
class KnowledgeApiController extends Controller
{
    public function __construct(private KnowledgeDocuments $documents)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $documents = Document::where('organization_id', $this->organizationId($request))->orderBy('id')->get();

        return response()->json([
            'statusCode' => 200,
            'documents' => $documents->map(fn (Document $document) => $this->documents->present($document))->all(),
        ]);
    }

    /** Add a document, or replace the text of the document with the same title. */
    public function save(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:128'],
            'content' => ['required', 'string', 'max:'.KnowledgeDocuments::MAX_CONTENT],
        ]);
        if ($validator->fails()) {
            return DeveloperApiResponse::validation($validator->errors());
        }

        $organizationId = $this->organizationId($request);

        try {
            $saved = $this->documents->save($organizationId, (string) $request->input('title'), (string) $request->input('content'));
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'ai_key_missing') {
                return DeveloperApiResponse::unprocessable(__('The AI assistant has no key to read documents with. Ask Botzo support to check the account.'), 'ai_key_missing');
            }

            return $this->failed($organizationId, $exception);
        } catch (Throwable $exception) {
            return $this->failed($organizationId, $exception);
        }

        $status = $saved['result'] === 'created' ? 201 : 200;

        return response()->json([
            'statusCode' => $status,
            'result' => $saved['result'],
            'document' => $this->documents->present($saved['document']),
        ], $status);
    }

    public function destroy(Request $request, string $document): JsonResponse
    {
        $deleted = Document::where('organization_id', $this->organizationId($request))->where('uuid', $document)->delete();

        return $deleted
            ? response()->json(['statusCode' => 200, 'deleted' => true])
            : DeveloperApiResponse::notFound(__('Document not found.'), 'document_not_found');
    }

    private function failed(int $organizationId, Throwable $exception): JsonResponse
    {
        Log::channel('intellireply')->warning('intellireply.document.api_failed', [
            'organization_id' => $organizationId,
            'error_code' => app(AiEmbeddingService::class)->isModelAccessError($exception) ? 'EMBEDDING_MODEL_UNAVAILABLE' : 'DOCUMENT_API_FAILED',
            'error' => $exception->getMessage(),
        ]);

        return DeveloperApiResponse::error(503, __('The document could not be read right now. Please try again in a minute.'), 'document_not_indexed');
    }

    private function organizationId(Request $request): int
    {
        /** @var OrganizationApiKey $key */
        $key = $request->attributes->get('developer_api_key');

        return (int) $key->organization_id;
    }
}
