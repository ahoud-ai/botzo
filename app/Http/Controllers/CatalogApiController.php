<?php

namespace App\Http\Controllers;

use App\Models\CatalogItem;
use App\Models\OrganizationApiKey;
use App\Services\Catalog\CatalogItems;
use App\Support\DeveloperApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * The catalog API: an organization sends its listings (properties, products, courses) so the
 * assistant can suggest them. The organization's own id for each listing is the key.
 */
class CatalogApiController extends Controller
{
    public function __construct(private CatalogItems $catalog)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $items = CatalogItem::query()
            ->where('organization_id', $this->organizationId($request))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', (string) $status))
            ->orderBy('id')
            ->paginate(100);

        return response()->json([
            'statusCode' => 200,
            'items' => collect($items->items())->map(fn (CatalogItem $item) => $this->catalog->present($item))->all(),
            'page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
            'total' => $items->total(),
        ]);
    }

    public function show(Request $request, string $item): JsonResponse
    {
        $found = $this->catalog->find($this->organizationId($request), $item);

        return $found
            ? response()->json(['statusCode' => 200, 'item' => $this->catalog->present($found)])
            : DeveloperApiResponse::notFound(__('Listing not found.'), 'item_not_found');
    }

    /** Add or replace up to 100 listings in one request; all or nothing. */
    public function bulk(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => ['required', 'array', 'min:1', 'max:'.CatalogItems::MAX_BULK],
            'items.*' => ['array'],
            ...CatalogItems::rules('items.*.'),
        ]);
        if ($validator->fails()) {
            return DeveloperApiResponse::validation($validator->errors());
        }

        $organizationId = $this->organizationId($request);
        $counts = ['created' => 0, 'updated' => 0];

        DB::transaction(function () use ($request, $organizationId, &$counts) {
            foreach ((array) $request->input('items') as $data) {
                $saved = $this->catalog->save($organizationId, (string) $data['id'], $data);
                $counts[$saved['created'] ? 'created' : 'updated']++;
            }
        });

        return response()->json(['statusCode' => 200, ...$counts]);
    }

    /** Add or replace one listing: a new listing, a new price, a listing that was sold. */
    public function update(Request $request, string $item): JsonResponse
    {
        $validator = Validator::make(
            ['id' => $item, ...$request->all()],
            CatalogItems::rules()
        );
        if ($validator->fails()) {
            return DeveloperApiResponse::validation($validator->errors());
        }

        $saved = $this->catalog->save($this->organizationId($request), $item, $request->all());

        return response()->json([
            'statusCode' => $saved['created'] ? 201 : 200,
            'item' => $this->catalog->present($saved['item']),
        ], $saved['created'] ? 201 : 200);
    }

    public function destroy(Request $request, string $item): JsonResponse
    {
        $found = $this->catalog->find($this->organizationId($request), $item);
        if (! $found) {
            return DeveloperApiResponse::notFound(__('Listing not found.'), 'item_not_found');
        }

        $found->delete();

        return response()->json(['statusCode' => 200, 'deleted' => true]);
    }

    private function organizationId(Request $request): int
    {
        /** @var OrganizationApiKey $key */
        $key = $request->attributes->get('developer_api_key');

        return (int) $key->organization_id;
    }
}
