<?php

namespace App\Http\Controllers;

use App\Models\SallaProduct;
use App\Services\Salla\SallaDemoStore;
use Illuminate\Http\Response;

/**
 * A storefront built from the Salla test store's real products, with the real assistant on it.
 * /salla shows it in a frame so merchants can talk to Mochi before installing.
 */
class SallaDemoController extends Controller
{
    public function __invoke(): Response
    {
        $widget = SallaDemoStore::widget();
        abort_unless($widget, 404);
        $store = SallaDemoStore::find();

        $products = SallaProduct::query()
            ->where('salla_store_id', $store->id)
            ->where('is_available', true)
            ->whereNotNull('image_url')
            ->orderBy('id')
            ->limit(12)
            ->get(['name', 'price', 'regular_price', 'currency', 'image_url']);

        return response()->view('salla.demo', [
            'store' => $store,
            'products' => $products,
            'widgetKey' => $widget->public_key,
            'lang' => str_starts_with(strtolower((string) app()->getLocale()), 'ar') ? 'ar' : 'en',
        ])->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }
}
