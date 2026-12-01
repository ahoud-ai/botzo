<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SallaProduct;
use App\Models\SallaStore;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebWidget;
use App\Services\Salla\SallaPanelAuth;
use App\Services\Salla\SallaPlans;
use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesOrganizationContext;
use Tests\TestCase;

/**
 * The panel opens inside Salla's dashboard. Salla vouches for the merchant, and a panel token can
 * only ever read its own store.
 */
class SallaPanelTest extends TestCase
{
    use CreatesOrganizationContext;
    use DatabaseTransactions;

    private const MERCHANT = 1976195620;

    private User $owner;

    private Organization $organization;

    private SallaStore $store;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'services.salla.app_id' => '896353331',
            'services.salla.introspect_url' => 'https://salla.test/introspect',
        ]);
        SubscriptionPlan::query()->where('metadata', 'like', '%"salla_plan_key"%')->forceDelete();
        app(SallaPlans::class)->setup();
        [$this->owner, $this->organization] = $this->createOwnerContext();
        $this->store = $this->newStore($this->organization, self::MERCHANT, 'متجر تجريبي');
    }

    private function newStore(Organization $organization, int $merchant, string $name): SallaStore
    {
        return SallaStore::create([
            'merchant_id' => $merchant,
            'organization_id' => $organization->id,
            'store_name' => $name,
            'status' => SallaStore::STATUS_INSTALLED,
            'access_token' => 'secret-access',
            'refresh_token' => 'secret-refresh',
            'installed_at' => now()->subDay(),
        ]);
    }

    private function fakeSalla(int $merchant = self::MERCHANT, bool $success = true, int $status = 200): void
    {
        Http::fake(['salla.test/*' => Http::response([
            'status' => $status,
            'success' => $success,
            'data' => ['merchant_id' => $merchant, 'user_id' => 7, 'exp' => now()->addHour()->toIso8601String()],
        ], $status)]);
    }

    private function signIn(): string
    {
        $this->fakeSalla();

        return (string) $this->postJson('/api/salla/panel/session', ['token' => 'em_tok_x'])->assertOk()->json('token');
    }

    private function overview(string $token): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/salla/panel/overview', ['Authorization' => 'Bearer '.$token]);
    }

    private function subscribe(string $until = '+1 month'): void
    {
        Subscription::query()->where('organization_id', $this->organization->id)->delete();
        Subscription::create([
            'organization_id' => $this->organization->id,
            'plan_id' => app(SallaPlans::class)->forName(null, self::MERCHANT)->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'valid_until' => now()->modify($until),
        ]);
    }

    public function test_the_page_opens_only_inside_salla_in_the_merchant_language(): void
    {
        $response = $this->get('/api/salla/panel?lang=ar&theme=dark')->assertOk();

        $this->assertStringContainsString('frame-ancestors https://s.salla.sa', (string) $response->headers->get('Content-Security-Policy'));
        $response->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false)->assertSee('data-theme="dark"', false);

        $this->get('/api/salla/panel?lang=en&theme=%3Cx%3E')->assertSee('dir="ltr"', false)->assertSee('data-theme="light"', false);
    }

    public function test_the_token_is_checked_with_salla_under_our_app_id(): void
    {
        $this->signIn();

        Http::assertSent(fn ($request) => $request->url() === 'https://salla.test/introspect'
            && $request->hasHeader('S-Source', '896353331')
            && $request['token'] === 'em_tok_x');
    }

    public function test_salla_refusing_the_token_or_an_unknown_store_gets_nothing(): void
    {
        $this->fakeSalla(self::MERCHANT, false, 401);
        $this->postJson('/api/salla/panel/session', ['token' => 'bad'])->assertUnauthorized()->assertExactJson(['error' => 'not_allowed']);

        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->fakeSalla(12345);
        $this->postJson('/api/salla/panel/session', ['token' => 'other'])->assertUnauthorized();

        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->fakeSalla();
        $this->postJson('/api/salla/panel/session', [])->assertUnauthorized();
    }

    public function test_an_answer_for_an_expired_token_or_with_no_expiry_is_refused(): void
    {
        foreach ([now()->subMinute()->toIso8601String(), now()->subMinute()->timestamp, null, 'not a date', ['x']] as $expiry) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['salla.test/*' => Http::response(['status' => 200, 'success' => true, 'data' => ['merchant_id' => self::MERCHANT, 'exp' => $expiry]])]);

            $this->postJson('/api/salla/panel/session', ['token' => 'em_tok_x'])->assertUnauthorized();
        }
    }

    public function test_salla_being_down_refuses_without_an_error_page(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

        $this->postJson('/api/salla/panel/session', ['token' => 'x'])->assertUnauthorized();
    }

    public function test_no_app_id_refuses_everything(): void
    {
        config(['services.salla.app_id' => '']);
        $this->fakeSalla();

        $this->postJson('/api/salla/panel/session', ['token' => 'x'])->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_an_uninstalled_store_cannot_sign_in_or_use_an_old_token(): void
    {
        $token = $this->signIn();
        $this->store->forceFill(['status' => SallaStore::STATUS_UNINSTALLED])->save();

        $this->overview($token)->assertUnauthorized();
        $this->postJson('/api/salla/panel/session', ['token' => 'em_tok_x'])->assertUnauthorized();
    }

    public function test_expired_forged_or_missing_panel_tokens_are_refused(): void
    {
        $this->overview(Crypt::encryptString(json_encode(['store' => $this->store->id, 'exp' => now()->subMinute()->timestamp])))->assertUnauthorized();
        $this->overview(base64_encode(json_encode(['store' => $this->store->id, 'exp' => now()->addHour()->timestamp])))->assertUnauthorized();
        $this->overview(Crypt::encryptString('not json'))->assertUnauthorized();
        $this->getJson('/api/salla/panel/overview')->assertUnauthorized();
    }

    public function test_a_panel_token_lasts_two_hours(): void
    {
        $token = app(SallaPanelAuth::class)->issue($this->store);

        $this->travel(119)->minutes();
        $this->assertNotNull(app(SallaPanelAuth::class)->storeFromPanelToken($token));

        $this->travel(2)->minutes();
        $this->assertNull(app(SallaPanelAuth::class)->storeFromPanelToken($token));
    }

    public function test_the_overview_shows_this_store_and_never_its_secrets(): void
    {
        $this->subscribe();
        WebWidget::create(['organization_id' => $this->organization->id, 'public_key' => WebWidget::generatePublicKey(), 'is_enabled' => true, 'allowed_domains' => []]);
        SallaProduct::create(['salla_store_id' => $this->store->id, 'salla_product_id' => 1, 'name' => 'فستان']);
        $this->store->forceFill(['products_synced_at' => now()])->save();

        [, $other] = $this->createOwnerContext();
        $otherStore = $this->newStore($other, 555, 'متجر آخر');
        SallaProduct::create(['salla_store_id' => $otherStore->id, 'salla_product_id' => 2, 'name' => 'جاكيت']);

        $response = $this->overview($this->signIn())
            ->assertOk()
            ->assertJsonPath('store_name', 'متجر تجريبي')
            ->assertJsonPath('assistant.running', true)
            ->assertJsonPath('products.count', 1)
            ->assertJsonPath('replies.limit', 1500)
            ->assertJsonPath('replies.used', 0);

        $this->assertStringNotContainsString('secret-', $response->getContent());
        $this->assertStringNotContainsString('متجر آخر', $response->getContent());
    }

    public function test_the_overview_gives_the_store_link_and_support_email_for_getting_started(): void
    {
        $this->store->forceFill(['store_domain' => 'http://demostore.salla.sa/dev-abc'])->save();

        $this->overview($this->signIn())
            ->assertOk()
            ->assertJsonPath('store_url', 'https://demostore.salla.sa/dev-abc')
            ->assertJsonPath('support_email', 'support@botzo.sa');

        $this->store->forceFill(['store_domain' => 'shop.example.com'])->save();
        $this->overview($this->signIn())->assertJsonPath('store_url', 'https://shop.example.com');

        $this->store->forceFill(['store_domain' => null])->save();
        $this->overview($this->signIn())->assertJsonPath('store_url', null);
    }

    private function settingsPayload(array $changes = []): array
    {
        return array_replace([
            'is_enabled' => true,
            'use_store_color' => true,
            'accent' => null,
            'position' => 'left',
            'assistant_name' => '',
            'welcome_text' => '',
            'return_policy' => '',
            'store_notes' => '',
        ], $changes);
    }

    private function saveSettings(string $token, array $changes = []): \Illuminate\Testing\TestResponse
    {
        return $this->putJson('/api/salla/panel/settings', $this->settingsPayload($changes), ['Authorization' => 'Bearer '.$token]);
    }

    private function createWidget(): WebWidget
    {
        return WebWidget::create([
            'organization_id' => $this->organization->id,
            'public_key' => WebWidget::generatePublicKey(),
            'is_enabled' => true,
            'allowed_domains' => ['demostore.salla.sa'],
            'settings' => ['theme' => 'store'],
        ]);
    }

    public function test_settings_save_and_keep_the_store_look(): void
    {
        $widget = $this->createWidget();

        $this->saveSettings($this->signIn(), [
            'use_store_color' => false,
            'accent' => '#7a1f2b',
            'position' => 'right',
            'assistant_name' => ' نورة ',
            'welcome_text' => 'حياك',
            'return_policy' => "خلال 7 أيام\nبحالته الأصلية",
        ])->assertOk()->assertJsonPath('accent', '#7A1F2B')->assertJsonPath('use_store_color', false)->assertJsonPath('assistant_name', 'نورة');

        $widget->refresh();
        $this->assertSame('store', $widget->settings['theme']);
        $this->assertSame('right', $widget->settings['position']);
        $this->assertSame('#7A1F2B', $widget->settings['accent']);
        $this->assertSame("خلال 7 أيام\nبحالته الأصلية", $this->store->refresh()->store_facts['merchant']['return_policy']);
    }

    public function test_going_back_to_the_store_color_clears_the_merchant_color(): void
    {
        $widget = $this->createWidget();
        $token = $this->signIn();

        $this->saveSettings($token, ['use_store_color' => false, 'accent' => '#7A1F2B'])->assertOk();
        $this->saveSettings($token, ['use_store_color' => true, 'accent' => '#7A1F2B'])->assertOk()->assertJsonPath('use_store_color', true)->assertJsonPath('accent', null);

        $this->assertArrayNotHasKey('accent', $widget->refresh()->settings);
    }

    public function test_bad_settings_are_refused(): void
    {
        $this->createWidget();
        $token = $this->signIn();

        $this->saveSettings($token, ['use_store_color' => false, 'accent' => 'red;background:url(x)'])->assertUnprocessable();
        $this->saveSettings($token, ['use_store_color' => false, 'accent' => null])->assertUnprocessable();
        $this->saveSettings($token, ['position' => 'top'])->assertUnprocessable();
        $this->saveSettings($token, ['assistant_name' => str_repeat('a', 41)])->assertUnprocessable();
        $this->saveSettings($token, ['return_policy' => str_repeat('a', 2001)])->assertUnprocessable();
        $this->putJson('/api/salla/panel/settings', $this->settingsPayload())->assertUnauthorized();
    }

    public function test_a_store_cannot_change_another_store_through_the_request(): void
    {
        $widget = $this->createWidget();
        [, $other] = $this->createOwnerContext();
        $otherStore = $this->newStore($other, 555, 'متجر آخر');
        $otherWidget = WebWidget::create(['organization_id' => $other->id, 'public_key' => WebWidget::generatePublicKey(), 'is_enabled' => true, 'allowed_domains' => []]);

        $this->saveSettings($this->signIn(), [
            'is_enabled' => false,
            'store_id' => $otherStore->id,
            'merchant_id' => 555,
            'organization_id' => $other->id,
            'public_key' => 'wgt_stolen',
        ])->assertOk();

        $this->assertTrue($otherWidget->refresh()->is_enabled);
        $this->assertFalse($widget->refresh()->is_enabled);
        $this->assertNotSame('wgt_stolen', $widget->public_key);
    }

    public function test_turning_mochi_off_closes_the_widget_in_the_store(): void
    {
        $widget = $this->createWidget();
        $this->subscribe();
        $token = $this->signIn();
        $this->getJson('/api/salla/widget/'.self::MERCHANT, ['Origin' => 'https://demostore.salla.sa'])->assertOk();

        $this->saveSettings($token, ['is_enabled' => false])->assertOk();

        $this->getJson('/api/salla/widget/'.self::MERCHANT, ['Origin' => 'https://demostore.salla.sa'])->assertForbidden();
        $this->getJson('/api/widget/'.$widget->public_key.'/config', ['Origin' => 'https://demostore.salla.sa'])->assertForbidden();
    }

    public function test_the_policy_notes_and_name_reach_the_assistant_and_a_sync_keeps_them(): void
    {
        $widget = $this->createWidget();
        $this->saveSettings($this->signIn(), [
            'assistant_name' => 'نورة',
            'return_policy' => 'الاسترجاع خلال 7 أيام',
            'store_notes' => 'نرد من 9 إلى 9',
        ])->assertOk();

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => Http::response(['data' => []])]);
        app(\App\Services\Salla\SallaStoreFacts::class)->sync($this->store->refresh());

        $contact = \App\Models\Contact::create(['organization_id' => $this->organization->id, 'first_name' => 'v', 'phone' => 'web:p-'.uniqid(), 'created_by' => $this->owner->id]);
        $text = implode("\n", app(\App\Services\Salla\SallaShoppingAssistant::class)->instructions($contact, $widget->refresh()));

        $this->assertStringContainsString('Your name in this store is "نورة"', $text);
        $this->assertStringContainsString('الاسترجاع خلال 7 أيام', $text);
        $this->assertStringContainsString('نرد من 9 إلى 9', $text);
    }

    private function visitor(Organization $organization, string $text): \App\Models\Contact
    {
        $contact = \App\Models\Contact::create([
            'organization_id' => $organization->id,
            'first_name' => 'زائر 1234',
            'channel' => \App\Models\Contact::CHANNEL_WEB,
            'ai_assistance_enabled' => 1,
            'created_by' => 0,
        ]);
        app(\App\Services\WebWidget\WebWidgetMessageStore::class)->storeText($contact, $text, 'inbound');

        return $contact;
    }

    private function auth(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_conversations_list_shows_only_this_stores_web_visitors_newest_first(): void
    {
        $token = $this->signIn();
        $older = $this->visitor($this->organization, 'الأقدم');
        $newer = $this->visitor($this->organization, 'الأحدث');
        \App\Models\Contact::create(['organization_id' => $this->organization->id, 'first_name' => 'واتساب', 'phone' => '966500000000', 'created_by' => 0]);
        [, $other] = $this->createOwnerContext();
        $this->visitor($other, 'سر متجر آخر');

        $response = $this->getJson('/api/salla/panel/conversations', $this->auth($token))->assertOk();

        $this->assertSame([$newer->id, $older->id], array_column($response->json('conversations'), 'id'));
        $response->assertJsonPath('conversations.0.last_message', 'الأحدث')->assertJsonPath('conversations.0.needs_team', true);
        $this->assertStringNotContainsString('سر متجر آخر', $response->getContent());
    }

    public function test_another_stores_conversation_does_not_exist(): void
    {
        $token = $this->signIn();
        [, $other] = $this->createOwnerContext();
        $theirs = $this->visitor($other, 'سر متجر آخر');
        $url = '/api/salla/panel/conversations/'.$theirs->id;

        $this->getJson($url, $this->auth($token))->assertNotFound();
        $this->postJson($url.'/reply', ['text' => 'اختراق'], $this->auth($token))->assertNotFound();
        $this->postJson($url.'/resume', [], $this->auth($token))->assertNotFound();

        $this->assertSame(1, \App\Models\Chat::where('contact_id', $theirs->id)->count());
        $this->assertNull($theirs->refresh()->ai_paused_until);
    }

    public function test_a_whatsapp_contact_cannot_be_reached_from_the_panel(): void
    {
        $contact = \App\Models\Contact::create(['organization_id' => $this->organization->id, 'first_name' => 'واتساب', 'phone' => '966500000000', 'created_by' => 0]);

        $this->getJson('/api/salla/panel/conversations/'.$contact->id, $this->auth($this->signIn()))->assertNotFound();
    }

    public function test_a_reply_reaches_the_visitor_and_pauses_mochi_until_resumed(): void
    {
        $token = $this->signIn();
        $contact = $this->visitor($this->organization, 'وين طلبي');
        $url = '/api/salla/panel/conversations/'.$contact->id;

        $this->postJson($url.'/reply', ['text' => '  أبشر، نتابعه لك  '], $this->auth($token))
            ->assertOk()
            ->assertJsonPath('assistant_paused', true)
            ->assertJsonPath('messages.1.from', 'team')
            ->assertJsonPath('messages.1.text', 'أبشر، نتابعه لك');

        $chat = \App\Models\Chat::where('contact_id', $contact->id)->latest('id')->first();
        $this->assertSame('outbound', $chat->type);
        $this->assertNotNull($chat->user_id);
        $this->assertTrue(app(\App\Services\IntelliReply\AiConversationPauseService::class)->isPaused($contact->refresh()));

        $this->postJson($url.'/resume', [], $this->auth($token))->assertOk()->assertJsonPath('assistant_paused', false);
    }

    public function test_an_empty_or_too_long_reply_is_refused_and_tokens_are_required(): void
    {
        $token = $this->signIn();
        $contact = $this->visitor($this->organization, 'هلا');
        $url = '/api/salla/panel/conversations/'.$contact->id;

        $this->postJson($url.'/reply', ['text' => "  \x01 "], $this->auth($token))->assertUnprocessable();
        $this->postJson($url.'/reply', ['text' => str_repeat('a', 1001)], $this->auth($token))->assertUnprocessable();
        $this->postJson($url.'/reply', ['text' => 'هلا'])->assertUnauthorized();
        $this->getJson('/api/salla/panel/conversations')->assertUnauthorized();
        $this->assertSame(1, \App\Models\Chat::where('contact_id', $contact->id)->count());
    }

    public function test_the_overview_says_why_mochi_is_off(): void
    {
        $token = $this->signIn();
        WebWidget::create(['organization_id' => $this->organization->id, 'public_key' => WebWidget::generatePublicKey(), 'is_enabled' => true, 'allowed_domains' => []]);

        $this->overview($token)->assertOk()->assertJsonPath('assistant.running', false)->assertJsonPath('assistant.has_subscription', false)->assertJsonPath('subscription', null);

        $this->subscribe();
        WebWidget::query()->where('organization_id', $this->organization->id)->update(['is_enabled' => false]);

        $this->overview($token)->assertOk()->assertJsonPath('assistant.running', false)->assertJsonPath('assistant.widget_enabled', false)->assertJsonPath('assistant.has_subscription', true);
    }
}
