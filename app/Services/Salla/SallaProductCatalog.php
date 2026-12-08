<?php

namespace App\Services\Salla;

use App\Models\SallaProduct;
use App\Models\SallaStore;
use Illuminate\Support\Collection;

/**
 * Finds a store's products for the assistant, and describes them for the widget's product cards.
 */
class SallaProductCatalog
{
    private const CANDIDATES = 300;

    /** Product types a shopper can buy with one button. The rest (donations, bookings) need the product page. */
    private const CHAT_BUYABLE_TYPES = ['product', 'food', 'digital', 'service', 'codes'];

    /** Words that say nothing about the product, already normalized. */
    private const STOP_WORDS = [
        'ابغي', 'ابي', 'اريد', 'عايز', 'عايزه', 'عندك', 'عندكم', 'عندكو', 'في', 'فيه', 'هل', 'كم', 'سعر', 'سعره', 'سعرها', 'بكم', 'وش', 'ايش', 'اي', 'ايه',
        'من', 'علي', 'الي', 'لو', 'ممكن', 'ابحث', 'دور', 'هذا', 'هذي', 'هاذا', 'ده', 'دي', 'لي', 'لك', 'مع', 'او', 'شي', 'شيء', 'منتج', 'منتجات',
        'the', 'a', 'an', 'do', 'you', 'have', 'i', 'want', 'need', 'how', 'much', 'is', 'for', 'of', 'price', 'product', 'products',
        'something', 'anything', 'any', 'show', 'me', 'what',
    ];

    /** Words around a price ("under 100 riyals"), already normalized. They limit the price, not the kind of product. */
    private const PRICE_WORDS = [
        'اقل', 'باقل', 'تحت', 'دون', 'اكثر', 'باكثر', 'فوق', 'اعلي', 'بين', 'الي', 'لين', 'لحد', 'حدود', 'بحدود', 'ريال', 'رس', 'ر',
        'under', 'below', 'less', 'than', 'over', 'above', 'more', 'between', 'and', 'max', 'up', 'to', 'sar', 'riyal', 'riyals',
    ];

    public function searchText(string $name, string $category, string $description, mixed $brand, array $tags, array $options): string
    {
        $tagNames = collect($tags)->map(fn ($tag) => is_array($tag) ? ($tag['name'] ?? '') : $tag)->filter(fn ($tag) => is_string($tag));
        $values = collect($options)->flatMap(fn ($option) => array_merge([$option['name'] ?? ''], array_column((array) ($option['values'] ?? []), 'name')));

        return $this->normalize(implode(' ', array_merge(
            [$name, $category, is_string($brand) ? $brand : ''],
            $tagNames->all(),
            $values->all(),
            [mb_substr($description, 0, 1000)]
        )));
    }

    /**
     * Available products matching the text, best first. A price in the text ("under 100", "بين 50 و 100")
     * limits the results, so "anything under 100 riyals" lists the cheapest products even with no product named.
     */
    public function search(SallaStore $store, string $text, int $limit = 5): Collection
    {
        [$min, $max] = $this->priceRange($text);
        $priced = $min !== null || $max !== null;
        $terms = $this->terms($text, $priced);

        if ($terms === [] && ! $priced) {
            return collect();
        }

        $products = SallaProduct::query()
            ->where('salla_store_id', $store->id)
            ->where('is_available', true)
            ->when($min !== null, fn ($query) => $query->where('price', '>=', $min))
            ->when($max !== null, fn ($query) => $query->where('price', '<=', $max))
            ->when($terms !== [], fn ($query) => $query->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhere('search_text', 'like', '%'.addcslashes($term, '%_\\').'%');
                }
            }))
            ->when($terms === [], fn ($query) => $query->orderBy('price'))
            ->limit(self::CANDIDATES)
            ->get();

        if ($terms === []) {
            return $products->take($limit)->values();
        }

        $found = $products
            ->map(fn (SallaProduct $product) => ['product' => $product, 'score' => $this->score($product, $terms)])
            ->filter(fn (array $match) => $match['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('product')
            ->values();

        // "Something nice under 100": no product is "nice", so the price alone decides.
        if ($found->isEmpty() && $priced) {
            return $this->search($store, $this->priceOnly($text), $limit);
        }

        return $found;
    }

    /** The text with every word that is not about the price removed. */
    private function priceOnly(string $text): string
    {
        [$min, $max] = $this->priceRange($text);

        return trim(($min !== null ? 'over '.(int) $min.' ' : '').($max !== null ? 'under '.(int) $max : ''));
    }

    /**
     * The price limits a shopper wrote, as [min, max]; null where there is none.
     *
     * @return array{0: ?float, 1: ?float}
     */
    public function priceRange(string $text): array
    {
        $text = ' '.$this->normalize(strtr($text, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9']
        ))).' ';

        if (preg_match('/\s(?:بين|between|من|from)\s+(\d+)\s+(?:و|and|الي|لين|لحد|to)\s*(\d+)\s/u', $text, $m)
            || preg_match('/\s(\d+)\s+(?:الي|لين|to)\s+(\d+)\s/u', $text, $m)) {
            return [(float) min($m[1], $m[2]), (float) max($m[1], $m[2])];
        }

        $max = preg_match('/\s(?:ب?اقل|تحت|دون|ب?حدود|لحد|under|below|less than|max|up to)\s+(?:من\s+|than\s+)?(\d+)\s/u', $text, $m) ? (float) $m[1] : null;
        $min = preg_match('/\s(?:ب?اكثر|فوق|اعلي|over|above|more than)\s+(?:من\s+|than\s+)?(\d+)\s/u', $text, $m) ? (float) $m[1] : null;

        return [$min, $max];
    }

    public function byIds(SallaStore $store, array $ids): Collection
    {
        $products = SallaProduct::query()
            ->where('salla_store_id', $store->id)
            ->whereIn('salla_product_id', array_map('intval', $ids))
            ->get()
            ->keyBy('salla_product_id');

        return collect($ids)->map(fn ($id) => $products->get((int) $id))->filter()->values();
    }

    /** What the widget's product card shows. */
    public function card(SallaProduct $product): array
    {
        $options = collect((array) $product->options)->map(fn (array $option) => [
            'id' => (int) $option['id'],
            'name' => (string) $option['name'],
            'values' => array_values((array) ($option['values'] ?? [])),
        ])->all();

        return [
            'id' => $product->salla_product_id,
            'name' => $product->name,
            'price' => $product->price,
            'regular_price' => $product->regular_price,
            'currency' => $product->currency,
            'image' => $product->image_url,
            'url' => $product->url,
            'available' => $product->is_available,
            'options' => $options,
            'can_add' => $product->is_available && $this->canAddFromChat($product),
        ];
    }

    /** One line about a product for the assistant. */
    public function line(SallaProduct $product): string
    {
        $parts = [
            'id '.$product->salla_product_id,
            $product->name,
            rtrim(rtrim(number_format($product->price, 2, '.', ''), '0'), '.').' '.$product->currency,
        ];

        if ($product->regular_price) {
            $parts[] = 'on sale, was '.rtrim(rtrim(number_format($product->regular_price, 2, '.', ''), '0'), '.');
        }
        if ($product->category) {
            $parts[] = 'category: '.$product->category;
        }
        foreach ((array) $product->options as $option) {
            $values = collect((array) ($option['values'] ?? []))->reject(fn ($value) => $value['out_of_stock'] ?? false)->pluck('name')->implode(', ');
            if ($values !== '') {
                $parts[] = $option['name'].': '.$values;
            }
        }
        if ($product->description) {
            $parts[] = 'details: '.mb_substr($product->description, 0, 200);
        }

        return '- '.implode(' | ', $parts);
    }

    public function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي']);

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    /**
     * The words that name a product. With a price in the text, its numbers and price words are not.
     *
     * @return list<string>
     */
    private function terms(string $text, bool $priced = false): array
    {
        $terms = [];

        foreach (explode(' ', $this->normalize($text)) as $word) {
            $word = mb_strlen($word) > 4 && str_starts_with($word, 'ال') ? mb_substr($word, 2) : $word;

            if ($priced && (preg_match('/^[\d٠-٩]+$/u', $word) === 1 || in_array($word, self::PRICE_WORDS, true))) {
                continue;
            }

            if (mb_strlen($word) >= 2 && ! in_array($word, self::STOP_WORDS, true)) {
                $terms[$word] = true;
            }
        }

        return array_slice(array_keys($terms), 0, 8);
    }

    private function score(SallaProduct $product, array $terms): int
    {
        $name = $this->normalize($product->name);
        $score = 0;

        $text = ' '.$product->search_text.' ';

        foreach ($terms as $term) {
            if (str_contains(' '.$name.' ', ' '.$term.' ')) {
                $score += 4;
            } elseif (str_contains($name, $term)) {
                $score += 3;
            } elseif (preg_match('/[\s](?:ال)?'.preg_quote($term, '/').'/u', $text) === 1) {
                // The start of a word, so "فساتين" finds "الفساتين" while "غير" does not find "صغير".
                $score += 1;
            }
        }

        return $score;
    }

    /** One choice per option can be made in the card. Anything else needs the product page. */
    private function canAddFromChat(SallaProduct $product): bool
    {
        if (! in_array($product->type, self::CHAT_BUYABLE_TYPES, true)) {
            return false;
        }

        foreach ((array) $product->options as $option) {
            if (($option['type'] ?? '') === 'checkbox' || empty($option['values'])) {
                return false;
            }
        }

        return true;
    }
}
