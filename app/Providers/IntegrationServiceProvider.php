<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

final class IntegrationServiceProvider extends ServiceProvider
{
    private const CACHE_KEY = 'system_settings_cache';

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Prevent boot errors during migrations/seeding/CLI calls if database isn't ready
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            return;
        }

        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }
        } catch (\Exception $e) {
            return;
        }

        // Cache settings forever to minimize DB hits. We clear this cache when settings are updated.
        $settings = Cache::rememberForever(self::CACHE_KEY, function () {
            $allSettings = SystemSetting::all();
            $decryptedSettings = [];
            foreach ($allSettings as $setting) {
                $decryptedSettings[$setting->key] = SystemSetting::getOption($setting->key);
            }
            return $decryptedSettings;
        });

        // Map database setting key -> config path
        $configMapping = [
            'midtrans_active' => 'services.midtrans.active',
            'midtrans_mode' => 'services.midtrans.mode',
            'midtrans_server_key' => 'services.midtrans.server_key',
            'midtrans_client_key' => 'services.midtrans.client_key',
            'midtrans_merchant_id' => 'services.midtrans.merchant_id',
            'google_calendar_active' => 'services.google_calendar.active',
            'google_client_id' => 'services.google.client_id',
            'google_client_secret' => 'services.google.client_secret',
            'google_redirect_uri' => 'services.google.redirect',
        ];

        foreach ($configMapping as $dbKey => $configPath) {
            if (isset($settings[$dbKey]) && $settings[$dbKey] !== null) {
                config([$configPath => $settings[$dbKey]]);
            }
        }

        // Handle Midtrans environment URLs dynamically
        if (isset($settings['midtrans_mode'])) {
            $isProduction = $settings['midtrans_mode'] === 'production';
            config(['services.midtrans.is_production' => $isProduction]);
            config([
                'services.midtrans.base_url' => $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com',
                'services.midtrans.snap_base_url' => $isProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com',
                'services.midtrans.snap_script_url' => $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js',
            ]);
        }
    }
}
