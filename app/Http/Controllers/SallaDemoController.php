<?php

namespace App\Http\Controllers;

use App\Services\Salla\SallaDemoStore;
use Illuminate\Http\Response;

/**
 * The real Mochi from the Salla test store, open and filling the page.
 * /salla shows it in a frame so merchants can talk to it before installing.
 */
class SallaDemoController extends Controller
{
    public function __invoke(): Response
    {
        $widget = SallaDemoStore::widget();
        abort_unless($widget, 404);

        return response()->view('salla.demo', [
            'store' => SallaDemoStore::find(),
            'widgetKey' => $widget->public_key,
            'lang' => str_starts_with(strtolower((string) app()->getLocale()), 'ar') ? 'ar' : 'en',
        ])->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }
}
