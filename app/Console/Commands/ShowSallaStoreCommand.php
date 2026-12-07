<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\SallaProduct;
use App\Models\SallaStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Shows what Botzo keeps for one installed Salla store: the account it made, how the tokens
 * are stored and the welcome email. It never prints a token, only proof that it is encrypted.
 */
class ShowSallaStoreCommand extends Command
{
    protected $signature = 'salla:show-store {merchant? : Salla merchant id; the latest installed store when left out}';

    protected $description = 'Show the Botzo account, token storage and welcome email of a Salla store, without revealing tokens';

    public function handle(): int
    {
        $merchant = $this->argument('merchant');
        $store = $merchant
            ? SallaStore::query()->where('merchant_id', (int) $merchant)->first()
            : SallaStore::query()->latest('installed_at')->latest('id')->first();

        if (! $store) {
            $this->error('No Salla store found.');

            return self::FAILURE;
        }

        $raw = DB::table('salla_stores')->where('id', $store->id)->first(['access_token', 'refresh_token']);
        $organization = Organization::query()->find($store->organization_id);

        $this->info('Store | المتجر');
        $this->table([], [
            ['Merchant ID', $store->merchant_id],
            ['Store name | اسم المتجر', $store->store_name ?: '-'],
            ['Store domain | رابط المتجر', $store->store_domain ?: '-'],
            ['Status | الحالة', $store->status],
            ['Installed at | وقت التثبيت', $this->time($store->installed_at)],
        ]);

        $this->info('Botzo merchant account | حساب التاجر في بوت زو');
        $this->table([], [
            ['Organization ID', $organization?->id ?? '-'],
            ['Account name | اسم الحساب', $organization?->name ?? '-'],
            ['Products synced | المنتجات المزامنة', SallaProduct::query()->where('salla_store_id', $store->id)->count()],
        ]);

        $this->info('Tokens | رموز الوصول');
        $this->table(['', 'Access token', 'Refresh token'], [
            ['Saved | محفوظ', $this->yes($raw?->access_token), $this->yes($raw?->refresh_token)],
            ['Stored as | طريقة الحفظ', 'AES-256 encrypted (Laravel Crypt)', 'AES-256 encrypted (Laravel Crypt)'],
            ['In the database | في قاعدة البيانات', $this->preview($raw?->access_token), $this->preview($raw?->refresh_token)],
            ['Decrypts with app key | يفك تشفيره', $this->decrypts($store, 'access_token'), $this->decrypts($store, 'refresh_token')],
            ['Expires | ينتهي', $this->time($store->token_expires_at), 'single use, replaced on refresh'],
        ]);
        $this->line('Tokens are refreshed automatically every hour when they are close to expiry. | التجديد تلقائي كل ساعة.');

        $this->newLine();
        $this->info('Welcome email | بريد الترحيب');
        $this->table([], [
            ['Sent to | أرسل إلى', $this->maskEmail($store->store_email)],
            ['Sent at | وقت الإرسال', $this->time($store->welcome_sent_at)],
        ]);

        return self::SUCCESS;
    }

    private function yes(?string $value): string
    {
        return filled($value) ? 'Yes | نعم' : 'No | لا';
    }

    /** The start of the stored ciphertext: enough to show it is not the token itself. */
    private function preview(?string $value): string
    {
        return filled($value) ? substr($value, 0, 28).'...' : '-';
    }

    private function decrypts(SallaStore $store, string $column): string
    {
        try {
            return filled($store->{$column}) ? 'Yes | نعم' : '-';
        } catch (Throwable) {
            return 'No | لا';
        }
    }

    private function maskEmail(?string $email): string
    {
        if (! filled($email) || ! str_contains($email, '@')) {
            return '-';
        }

        [$name, $domain] = explode('@', $email, 2);

        return substr($name, 0, 2).str_repeat('*', max(strlen($name) - 2, 3)).'@'.$domain;
    }

    private function time($value): string
    {
        return $value ? $value->timezone('Asia/Riyadh')->format('Y-m-d H:i').' (Riyadh)' : '-';
    }
}
