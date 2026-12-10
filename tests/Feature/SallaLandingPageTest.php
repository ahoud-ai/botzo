<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Services\Salla\SallaPlans;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SallaLandingPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_salla_page_renders_with_the_salla_plans(): void
    {
        $response = $this->get('/salla');

        $response->assertOk();
        $page = $response->viewData('page');

        $this->assertSame('FrontendPremium/Salla', $page['component']);
        $this->assertSame(['basic', 'growth', 'pro'], array_column($page['props']['plans'], 'key'));

        foreach ($page['props']['plans'] as $plan) {
            $this->assertSame(SallaPlans::DEFINITIONS[$plan['key']]['price'], $plan['price']);
            $this->assertSame(SallaPlans::DEFINITIONS[$plan['key']]['price'] * 10, $plan['yearly']);
            $this->assertSame(SallaPlans::DEFINITIONS[$plan['key']]['replies'], $plan['replies']);
        }

        $this->assertStringStartsWith('https://apps.salla.sa', $page['props']['installUrl']);
        $this->assertNotSame('', $page['props']['seo']['title']);
        // Until Salla approves the listing the page says "coming soon".
        $this->assertFalse($page['props']['listed']);
    }

    public function test_a_configured_app_store_link_wins(): void
    {
        config(['services.salla.app_store_url' => 'https://apps.salla.sa/ar/app/123']);

        $this->get('/salla')->assertOk()->assertViewHas('page', fn ($page) => $page['props']['installUrl'] === 'https://apps.salla.sa/ar/app/123');
    }

    public function test_the_salla_privacy_policy_keeps_the_salla_header_and_other_pages_do_not(): void
    {
        Page::create(['name' => 'salla-app-privacy-policy', 'content' => 'سياسة']);
        Page::create(['name' => 'terms-of-use-test', 'content' => 'شروط']);

        $salla = $this->get('/pages/salla-app-privacy-policy')->assertOk()->viewData('page');
        $this->assertStringStartsWith('https://apps.salla.sa', $salla['props']['sallaSite']['installUrl']);
        $this->assertFalse($salla['props']['sallaSite']['listed']);

        $other = $this->get('/pages/terms-of-use-test')->assertOk()->viewData('page');
        $this->assertNull($other['props']['sallaSite']);
    }
}
