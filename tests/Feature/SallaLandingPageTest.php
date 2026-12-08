<?php

namespace Tests\Feature;

use App\Services\Salla\SallaPlans;
use Tests\TestCase;

class SallaLandingPageTest extends TestCase
{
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
}
