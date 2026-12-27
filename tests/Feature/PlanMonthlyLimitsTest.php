<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckSubscriptionStatus;
use App\Models\Campaign;
use App\Models\Chat;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\Subscription;
use App\Services\AddonStateService;
use App\Services\IntelliReply\AiModelPolicy;
use App\Services\IntelliReply\AiUsageLimiterService;
use App\Services\OrganizationUsageSummaryService;
use App\Services\SubscriptionFeatureUsageService;
use App\Services\SubscriptionPlanLimitService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\IntelliReply\Services\AIResponseService;
use Tests\Concerns\CreatesOrganizationContext;
use Tests\TestCase;

/** Monthly plan limits renew every month, also on yearly plans, and count only what the plan sells. */
class PlanMonthlyLimitsTest extends TestCase
{
    use CreatesOrganizationContext;
    use DatabaseTransactions;

    public function test_the_window_moves_every_month_of_a_yearly_plan(): void
    {
        $cases = [
            // now, window start, window end
            ['2026-01-31 10:00:00', '2026-01-31 10:00:00', '2026-02-28 09:59:59'],
            ['2026-02-28 09:59:59', '2026-01-31 10:00:00', '2026-02-28 09:59:59'],
            ['2026-02-28 10:00:00', '2026-02-28 10:00:00', '2026-03-31 09:59:59'],
            ['2026-04-01 00:00:00', '2026-03-31 10:00:00', '2026-04-30 09:59:59'],
            ['2027-01-30 00:00:00', '2026-12-31 10:00:00', '2027-01-31 10:00:00'],
            ['2027-06-01 00:00:00', '2026-12-31 10:00:00', '2027-01-31 10:00:00'],
        ];

        foreach ($cases as [$now, $start, $end]) {
            $this->assertSame([$start, $end], $this->window('2026-01-31 10:00:00', '2027-01-31 10:00:00', $now), $now);
        }
    }

    public function test_a_monthly_plan_keeps_one_window_even_with_a_few_extra_days(): void
    {
        $this->assertSame(
            ['2026-05-01 00:00:00', '2026-06-03 23:59:59'],
            $this->window('2026-05-01 00:00:00', '2026-06-03 23:59:59', '2026-06-02 12:00:00')
        );
    }

    public function test_a_yearly_plan_gets_its_messages_again_every_month(): void
    {
        [$organizationId, $contactId] = $this->yearly(['message_limit' => 2], '2026-01-10 12:00:00');
        $usage = app(SubscriptionFeatureUsageService::class);

        foreach (['2026-01-15 08:00:00', '2026-01-20 08:00:00'] as $sentAt) {
            $this->message($organizationId, $contactId, $sentAt);
        }

        $this->travelTo(Carbon::parse('2026-01-25 12:00:00'));
        $this->assertTrue($usage->isReached($organizationId, 'message_limit'));

        $this->travelTo(Carbon::parse('2026-02-11 12:00:00'));
        $this->assertSame(0, $usage->snapshot($organizationId, 'message_limit')['used']);
        $this->assertFalse($usage->isReached($organizationId, 'message_limit'));
    }

    public function test_the_first_messages_after_subscribing_are_counted(): void
    {
        [$organizationId, $contactId] = $this->yearly(['message_limit' => 5], '2026-01-10 12:00:00');
        // Five minutes after subscribing at noon in Riyadh; messages are stored in UTC.
        $this->message($organizationId, $contactId, '2026-01-10 09:05:00');

        $this->travelTo(Carbon::parse('2026-01-10 12:10:00'));
        $this->assertSame(1, app(SubscriptionFeatureUsageService::class)->snapshot($organizationId, 'message_limit')['used']);
    }

    public function test_a_yearly_plan_gets_its_assistant_replies_again_every_month(): void
    {
        Setting::updateOrCreate(['key' => 'enable_ai_billing'], ['value' => 1]);
        [$organizationId] = $this->yearly(['ai_text_response_limit' => 1, 'ai_audio_response_limit' => 1], '2026-01-10 12:00:00');
        $limiter = app(AiUsageLimiterService::class);

        $this->travelTo(Carbon::parse('2026-01-25 12:00:00'));
        $this->assertTrue($limiter->consumeText($organizationId, 'global'));
        $this->assertFalse($limiter->canUseText($organizationId, 'global'));

        $this->travelTo(Carbon::parse('2026-02-11 12:00:00'));
        $this->assertTrue($limiter->canUseText($organizationId, 'global'));
        $this->assertSame(0, $limiter->getSnapshot($organizationId)['text_count']);
    }

    public function test_campaigns_are_counted_per_month(): void
    {
        [$organizationId] = $this->yearly(['campaign_limit' => 1], '2026-01-10 12:00:00');
        $campaign = Campaign::create([
            'organization_id' => $organizationId, 'name' => 'January', 'template_id' => 0, 'contact_group_id' => 0,
            'metadata' => '[]', 'status' => 'scheduled', 'scheduled_at' => '2026-01-12 00:00:00', 'created_by' => 0,
            'created_at' => '2026-01-12 00:00:00',
        ]);
        $usage = app(SubscriptionFeatureUsageService::class);

        $this->travelTo(Carbon::parse('2026-01-25 12:00:00'));
        $this->assertTrue($usage->isReached($organizationId, 'campaign_limit'));

        // A later status change must not move an old campaign into the new month.
        $campaign->update(['status' => 'completed']);
        $this->assertSame('2026-01-12 00:00:00', $campaign->fresh()->getRawOriginal('created_at'));

        $this->travelTo(Carbon::parse('2026-02-11 12:00:00'));
        $this->assertFalse($usage->isReached($organizationId, 'campaign_limit'));
        $metric = collect(app(OrganizationUsageSummaryService::class)->build($organizationId)['metrics'])->firstWhere('key', 'campaigns');
        $this->assertSame([0, 1], [$metric['used'], $metric['limit']]);
    }

    public function test_website_visitors_do_not_use_up_the_contacts_of_the_plan(): void
    {
        [$organizationId] = $this->yearly(['contacts_limit' => 2], '2026-01-10 12:00:00');
        foreach (range(1, 3) as $ignored) {
            $this->contact($organizationId, Contact::CHANNEL_WEB);
        }
        $this->travelTo(Carbon::parse('2026-01-25 12:00:00'));
        $usage = app(SubscriptionFeatureUsageService::class);

        // The one WhatsApp contact made with the subscription.
        $this->assertSame(1, $usage->snapshot($organizationId, 'contacts_limit')['used']);

        $this->contact($organizationId, Contact::CHANNEL_WHATSAPP);
        $this->assertTrue($usage->isReached($organizationId, 'contacts_limit'));
    }

    public function test_a_large_model_runs_only_on_the_organizations_own_key(): void
    {
        $policy = app(AiModelPolicy::class);
        $this->assertSame('gpt-4.1-mini', $policy->modelFor('gpt-5.4', 'global'));
        $this->assertSame('gpt-4o-mini', $policy->modelFor('gpt-4o-mini', 'global'));
        $this->assertSame('gpt-5.4', $policy->modelFor('gpt-5.4', 'organization'));
        $this->assertTrue($policy->allows((string) config('intellireply.platform_key.fallback_model'), 'global'));

        Http::fake(['api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'ok']]]])]);
        [, $organization] = $this->createOwnerContext(['ai' => ['active' => true, 'model' => 'gpt-5.4']], true);

        foreach (['global' => 'gpt-4.1-mini', 'organization' => 'gpt-5.4'] as $source => $model) {
            app(AIResponseService::class)->chat($organization->id, 'text', [['role' => 'user', 'content' => 'hi']], ['key' => 'sk-test', 'source' => $source]);
            Http::assertSent(fn ($request) => $request['model'] === $model);
        }
    }

    public function test_the_settings_page_refuses_a_large_model_on_the_platform_key(): void
    {
        $this->mock(AddonStateService::class)->shouldReceive('isModuleEnabledForOrganization')->andReturn(true);
        Setting::updateOrCreate(['key' => 'ai_key_policy'], ['value' => 'hybrid']);
        Setting::updateOrCreate(['key' => 'ai_allow_org_override'], ['value' => 1]);
        Setting::updateOrCreate(['key' => 'ai_global_api_key_encrypted'], ['value' => Crypt::encryptString('sk-global')]);
        [$user, $organization] = $this->createOwnerContext();
        $this->createActiveSubscription($organization->id, ['ai_organization_key_enabled' => 1, 'addons' => ['AI Assistant' => true]]);
        $save = fn (array $payload) => $this->withoutMiddleware(CheckSubscriptionStatus::class)
            ->actingAs($user, 'user')
            ->withSession(['current_organization' => $organization->id])
            ->post('/automation/ai/setup', $payload + ['active' => true, 'model' => 'gpt-5.4', 'max_tokens' => 512, 'temperature' => 0.7]);

        $save(['key_source' => 'global'])->assertSessionHasErrors('model');
        $this->assertNull(data_get(json_decode($organization->fresh()->metadata, true), 'ai.model'));

        $save(['key_source' => 'global', 'model' => 'gpt-4o-mini'])->assertSessionHasNoErrors();
        $save(['key_source' => 'organization', 'api_key' => 'sk-own'])->assertSessionHasNoErrors();
        $this->assertSame('gpt-5.4', data_get(json_decode($organization->fresh()->metadata, true), 'ai.model'));
    }

    /** @return array{0:string,1:string} */
    private function window(string $start, string $until, string $now): array
    {
        $subscription = (new Subscription())->setRawAttributes(['start_date' => $start, 'valid_until' => $until], true);
        $window = app(SubscriptionPlanLimitService::class)->usageWindow($subscription, \Illuminate\Support\Carbon::parse($now));

        return [$window['start']->toDateTimeString(), $window['end']->toDateTimeString()];
    }

    /** @return array{0:int,1:int} */
    private function yearly(array $planMetadata, string $start): array
    {
        $this->travelTo(Carbon::parse($start));
        [, $organization] = $this->createOwnerContext();
        $this->createActiveSubscription($organization->id, $planMetadata)->update(['valid_until' => now()->addYear()]);

        return [$organization->id, $this->contact($organization->id, Contact::CHANNEL_WHATSAPP)->id];
    }

    private function contact(int $organizationId, string $channel): Contact
    {
        return Contact::create([
            'organization_id' => $organizationId,
            'first_name' => 'Contact',
            'phone' => $channel === Contact::CHANNEL_WEB ? null : '+9665'.random_int(10000000, 99999999),
            'channel' => $channel,
            'created_by' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function message(int $organizationId, int $contactId, string $createdAtUtc): void
    {
        Chat::create([
            'organization_id' => $organizationId, 'contact_id' => $contactId, 'wam_id' => (string) Str::uuid(),
            'type' => 'outbound', 'metadata' => '{}', 'status' => 'sent', 'created_at' => $createdAtUtc,
        ]);
    }
}
