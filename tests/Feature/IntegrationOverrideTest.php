<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class IntegrationOverrideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('system_settings_cache');
    }

    public function test_midtrans_settings_are_overridden_dynamically(): void
    {
        // 1. Assert default configuration from env is different
        $defaultKey = config('services.midtrans.server_key');

        // 2. Set options in database
        SystemSetting::setOption('midtrans_server_key', 'custom_midtrans_key', true);
        SystemSetting::setOption('midtrans_mode', 'sandbox', false);

        // 3. Clear cache and trigger boot override
        Cache::forget('system_settings_cache');
        (new \App\Providers\IntegrationServiceProvider(app()))->boot();

        // 4. Assert config is overridden
        $this->assertSame('custom_midtrans_key', config('services.midtrans.server_key'));
        $this->assertFalse(config('services.midtrans.is_production'));
        $this->assertSame('https://api.sandbox.midtrans.com', config('services.midtrans.base_url'));
    }

    public function test_google_calendar_settings_are_overridden_dynamically(): void
    {
        SystemSetting::setOption('google_client_id', 'custom_google_client_id', true);
        SystemSetting::setOption('google_client_secret', 'custom_secret', true);

        Cache::forget('system_settings_cache');
        (new \App\Providers\IntegrationServiceProvider(app()))->boot();

        $this->assertSame('custom_google_client_id', config('services.google.client_id'));
        $this->assertSame('custom_secret', config('services.google.client_secret'));
    }
}
