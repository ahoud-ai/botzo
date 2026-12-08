<?php

namespace App\Services\Catalog;

use App\Models\CatalogItem;
use App\Services\Salla\SallaProductCatalog;
use App\Services\WebWidget\ConversationSubject;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * An organization's catalog as the API keeps it: the rules for one listing, saving it, and finding
 * the listings that match what a visitor asked. Text is kept as one plain line per field, because
 * the assistant reads it and it must never pass for instructions.
 */
class CatalogItems
{
    public const MAX_BULK = 100;

    public const MAX_DETAILS = 30;

    private const CANDIDATES = 300;

    /** Words that say nothing about the listing, already normalized. */
    private const STOP_WORDS = [
        'ابغي', 'ابي', 'اريد', 'عايز', 'عايزه', 'عندك', 'عندكم', 'عندكو', 'في', 'فيه', 'هل', 'كم', 'سعر', 'سعره', 'سعرها', 'بكم', 'وش', 'ايش', 'اي', 'ايه',
        'من', 'علي', 'الي', 'لو', 'ممكن', 'ابحث', 'هذا', 'هذي', 'ده', 'دي', 'لي', 'لك', 'مع', 'او', 'شي', 'شيء', 'عقار', 'عقارات', 'متاح', 'متاحه',
        'اقل', 'اكثر', 'حدود', 'تحت', 'فوق', 'مليون', 'الف', 'ريال', 'بس', 'كذا', 'يا', 'لوسمحت', 'سمحت', 'شكرا', 'ابغا', 'ابغى', 'محتاج',
        'the', 'a', 'an', 'do', 'you', 'have', 'i', 'want', 'need', 'how', 'much', 'is', 'for', 'of', 'in', 'price', 'any', 'show', 'me',
    ];

    /** One word finds the other: "شقق" finds a listing of type "شقة". Normalized forms. */
    private const PLURALS = [
        'شقه' => 'شقق', 'فيلا' => 'فلل', 'فله' => 'فلل', 'ارض' => 'اراضي', 'محل' => 'محلات', 'مكتب' => 'مكاتب',
        'عماره' => 'عمائر عماير', 'دور' => 'ادوار', 'استراحه' => 'استراحات', 'شاليه' => 'شاليهات', 'مستودع' => 'مستودعات',
        'معرض' => 'معارض', 'مزرعه' => 'مزارع', 'غرفه' => 'غرف', 'دوبلكس' => 'دوبلكسات', 'بيت' => 'بيوت', 'منزل' => 'منازل',
    ];

    public function __construct(private readonly SallaProductCatalog $text)
    {
    }

    /** Validation rules for one listing, under $prefix ('' for a single listing, 'items.*.' in a batch). */
    public static function rules(string $prefix = '', bool $withId = true): array
    {
        return array_filter([
            "{$prefix}id" => $withId ? ['required', 'string', 'max:100'] : null,
            "{$prefix}title" => ['required', 'string', 'max:200'],
            "{$prefix}type" => ['nullable', 'string', 'max:60'],
            "{$prefix}status" => ['nullable', 'string', Rule::in(CatalogItem::STATUSES)],
            "{$prefix}price" => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            "{$prefix}currency" => ['nullable', 'string', 'max:8'],
            "{$prefix}city" => ['nullable', 'string', 'max:100'],
            "{$prefix}district" => ['nullable', 'string', 'max:100'],
            "{$prefix}url" => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            "{$prefix}image" => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            "{$prefix}description" => ['nullable', 'string', 'max:2000'],
            "{$prefix}details" => ['nullable', 'array', 'max:'.self::MAX_DETAILS],
        ]);
    }

    /**
     * Add or replace one listing. Fields left out of $data are cleared: the request is the whole listing.
     *
     * @return array{item: CatalogItem, created: bool}
     */
    public function save(int $organizationId, string $externalId, array $data): array
    {
        $details = [];
        foreach (array_slice((array) ($data['details'] ?? []), 0, self::MAX_DETAILS, true) as $label => $value) {
            $label = ConversationSubject::text(is_string($label) ? $label : '', 60);
            $value = ConversationSubject::text($value, 300);
            if ($label !== '' && $value !== '') {
                $details[$label] = $value;
            }
        }

        $fields = [
            'title' => ConversationSubject::text($data['title'] ?? '', 200),
            'category' => $this->nullable($data['type'] ?? null, 60),
            'status' => in_array($data['status'] ?? null, CatalogItem::STATUSES, true) ? $data['status'] : CatalogItem::STATUS_AVAILABLE,
            'price' => isset($data['price']) && is_numeric($data['price']) ? round((float) $data['price'], 2) : null,
            'currency' => strtoupper(ConversationSubject::text($data['currency'] ?? '', 8)) ?: 'SAR',
            'city' => $this->nullable($data['city'] ?? null, 100),
            'district' => $this->nullable($data['district'] ?? null, 100),
            'url' => $this->link($data['url'] ?? null),
            'image_url' => $this->link($data['image'] ?? null),
            'description' => $this->nullable($data['description'] ?? null, 2000),
            'details' => $details === [] ? null : $details,
        ];
        $fields['search_text'] = $this->searchText($fields);

        $item = CatalogItem::query()->firstOrNew([
            'organization_id' => $organizationId,
            'external_id' => ConversationSubject::text($externalId, 100),
        ]);
        $created = ! $item->exists;
        $item->fill($fields)->save();

        return ['item' => $item, 'created' => $created];
    }

    public function find(int $organizationId, string $externalId): ?CatalogItem
    {
        return CatalogItem::query()->where('organization_id', $organizationId)->where('external_id', $externalId)->first();
    }

    public function has(int $organizationId): bool
    {
        return CatalogItem::query()->where('organization_id', $organizationId)->exists();
    }

    /** Available listings matching the text, best first. */
    public function search(int $organizationId, string $text, int $limit = 5): Collection
    {
        $terms = $this->terms($text);

        if ($terms === []) {
            return collect();
        }

        $items = CatalogItem::query()
            ->where('organization_id', $organizationId)
            ->where('status', CatalogItem::STATUS_AVAILABLE)
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhere('search_text', 'like', '%'.addcslashes($term, '%_\\').'%');
                }
            })
            ->limit(self::CANDIDATES)
            ->get();

        return $items
            ->map(fn (CatalogItem $item) => ['item' => $item, 'score' => $this->score($item, $terms)])
            ->filter(fn (array $match) => $match['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('item')
            ->values();
    }

    /** What the catalog has, for a visitor whose question matched nothing: types and places. */
    public function summary(int $organizationId): array
    {
        $available = CatalogItem::query()->where('organization_id', $organizationId)->where('status', CatalogItem::STATUS_AVAILABLE);

        return [
            'count' => (clone $available)->count(),
            'types' => (clone $available)->whereNotNull('category')->distinct()->limit(20)->pluck('category')->all(),
            'places' => (clone $available)->whereNotNull('city')->distinct()->limit(20)->pluck('city')->all(),
        ];
    }

    /** One line about a listing for the assistant. */
    public function line(CatalogItem $item): string
    {
        $parts = ['id '.$item->external_id, $item->title];

        if ($item->category) {
            $parts[] = 'type: '.$item->category;
        }
        if ($item->price !== null) {
            $parts[] = 'price: '.number_format($item->price, fmod($item->price, 1.0) === 0.0 ? 0 : 2, '.', ',').' '.$item->currency;
        }
        if ($place = trim(implode('، ', array_filter([$item->city, $item->district])))) {
            $parts[] = 'place: '.$place;
        }
        foreach ((array) $item->details as $label => $value) {
            $parts[] = $label.': '.$value;
        }
        if ($item->description) {
            $parts[] = 'about: '.mb_substr($item->description, 0, 200);
        }
        if ($item->url) {
            $parts[] = 'link: '.$item->url;
        }

        return '- '.implode(' | ', $parts);
    }

    /** What the API returns for a listing. */
    public function present(CatalogItem $item): array
    {
        return [
            'id' => $item->external_id,
            'title' => $item->title,
            'type' => $item->category,
            'status' => $item->status,
            'price' => $item->price,
            'currency' => $item->currency,
            'city' => $item->city,
            'district' => $item->district,
            'url' => $item->url,
            'image' => $item->image_url,
            'description' => $item->description,
            'details' => (object) ((array) $item->details),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }

    private function searchText(array $fields): string
    {
        $words = [$fields['title'], (string) $fields['category'], (string) $fields['city'], (string) $fields['district']];
        foreach ((array) $fields['details'] as $label => $value) {
            $words[] = $label.' '.$value;
        }
        $words[] = mb_substr((string) $fields['description'], 0, 1000);

        $text = $this->text->normalize(implode(' ', $words));

        // Plural and singular find each other.
        $extra = [];
        foreach (explode(' ', $text) as $word) {
            $bare = mb_strlen($word) > 4 && str_starts_with($word, 'ال') ? mb_substr($word, 2) : $word;
            if (isset(self::PLURALS[$bare])) {
                $extra[] = self::PLURALS[$bare];
            }
        }

        return trim($text.' '.implode(' ', array_unique($extra)));
    }

    /** @return list<string> */
    private function terms(string $text): array
    {
        $terms = [];

        foreach (explode(' ', $this->text->normalize($text)) as $word) {
            $word = mb_strlen($word) > 4 && str_starts_with($word, 'ال') ? mb_substr($word, 2) : $word;

            if (mb_strlen($word) >= 2 && ! in_array($word, self::STOP_WORDS, true) && ! ctype_digit($word)) {
                $terms[$word] = true;
            }
        }

        return array_slice(array_keys($terms), 0, 8);
    }

    private function score(CatalogItem $item, array $terms): int
    {
        $title = $this->text->normalize($item->title);
        $place = $this->text->normalize(trim($item->city.' '.$item->district));
        $text = ' '.$item->search_text.' ';
        $score = 0;

        foreach ($terms as $term) {
            if (str_contains(' '.$title.' ', ' '.$term.' ') || str_contains(' '.$place.' ', ' '.$term.' ')) {
                $score += 4;
            } elseif (str_contains($title, $term)) {
                $score += 3;
            } elseif (preg_match('/[\s](?:ال)?'.preg_quote($term, '/').'/u', $text) === 1) {
                // The start of a word, so "النرجس" finds "حي النرجس" while "رجس" does not.
                $score += 1;
            }
        }

        return $score;
    }

    private function nullable(mixed $value, int $max): ?string
    {
        $text = ConversationSubject::text($value, $max);

        return $text === '' ? null : $text;
    }

    private function link(mixed $value): ?string
    {
        $url = ConversationSubject::text($value, 500);

        return preg_match('#^https?://#i', $url) ? $url : null;
    }
}
