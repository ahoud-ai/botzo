<?php

namespace App\Services\Salla;

use App\Models\SallaStore;
use App\Models\WebWidget;

/** The Salla test store shown live on /salla. Set by SALLA_DEMO_MERCHANT_ID; off when empty. */
class SallaDemoStore
{
    public static function find(): ?SallaStore
    {
        $merchant = (string) config('services.salla.demo_merchant_id', '');

        return $merchant !== '' && ctype_digit($merchant)
            ? SallaStore::query()->where('merchant_id', $merchant)->where('status', 'installed')->first()
            : null;
    }

    /**
     * The demo store's widget, only while it can answer: enabled, and the store's subscription running.
     * Without it /salla hides the live demo instead of showing a store where Mochi stays silent.
     */
    public static function widget(): ?WebWidget
    {
        $store = self::find();
        $widget = $store
            ? WebWidget::query()->where('organization_id', $store->organization_id)->where('is_enabled', true)->first()
            : null;

        return $widget && app(SallaStoreAccess::class)->assistantAllowed((int) $store->organization_id) ? $widget : null;
    }

    public static function is(SallaStore $store): bool
    {
        $merchant = (string) config('services.salla.demo_merchant_id', '');

        return $merchant !== '' && (string) $store->merchant_id === $merchant;
    }
}
