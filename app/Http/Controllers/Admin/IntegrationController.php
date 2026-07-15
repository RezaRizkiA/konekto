<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\LogAdminUserAuditEventAction;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

final class IntegrationController extends Controller
{
    private const CACHE_KEY = 'system_settings_cache';

    /**
     * Display the integrations settings page.
     */
    public function index(): Response
    {
        $settings = [
            'midtrans_active' => filter_var(SystemSetting::getOption('midtrans_active', false), FILTER_VALIDATE_BOOLEAN),
            'midtrans_mode' => SystemSetting::getOption('midtrans_mode', 'sandbox'),
            'midtrans_server_key' => $this->maskValue((string) SystemSetting::getOption('midtrans_server_key', '')),
            'midtrans_client_key' => $this->maskValue((string) SystemSetting::getOption('midtrans_client_key', '')),
            'midtrans_merchant_id' => $this->maskValue((string) SystemSetting::getOption('midtrans_merchant_id', '')),
            
            'google_calendar_active' => filter_var(SystemSetting::getOption('google_calendar_active', false), FILTER_VALIDATE_BOOLEAN),
            'google_client_id' => $this->maskValue((string) SystemSetting::getOption('google_client_id', '')),
            'google_client_secret' => $this->maskValue((string) SystemSetting::getOption('google_client_secret', '')),
            'google_redirect_uri' => SystemSetting::getOption('google_redirect_uri', config('services.google.redirect', '')),
        ];

        return Inertia::render('Admin/Settings/Integrations', [
            'settings' => $settings,
            'webhookUrls' => [
                'midtrans' => route('payments.midtrans.notification'),
                'google' => route('admin.settings.integrations.index'), // Fallback/default URL displayed
            ]
        ]);
    }

    /**
     * Update the integration settings.
     */
    public function update(Request $request, LogAdminUserAuditEventAction $audit): RedirectResponse
    {
        $validated = $request->validate([
            'midtrans_active' => 'required|boolean',
            'midtrans_mode' => 'required|in:sandbox,production',
            'midtrans_server_key' => 'nullable|string',
            'midtrans_client_key' => 'nullable|string',
            'midtrans_merchant_id' => 'nullable|string',
            'google_calendar_active' => 'required|boolean',
            'google_client_id' => 'nullable|string',
            'google_client_secret' => 'nullable|string',
            'google_redirect_uri' => 'nullable|string',
        ]);

        $actor = $request->user();
        if ($actor === null) {
            abort(401);
        }

        $before = [];
        $after = [];

        $keysToUpdate = [
            'midtrans_active' => ['encrypt' => false],
            'midtrans_mode' => ['encrypt' => false],
            'midtrans_server_key' => ['encrypt' => true],
            'midtrans_client_key' => ['encrypt' => true],
            'midtrans_merchant_id' => ['encrypt' => true],
            'google_calendar_active' => ['encrypt' => false],
            'google_client_id' => ['encrypt' => true],
            'google_client_secret' => ['encrypt' => true],
            'google_redirect_uri' => ['encrypt' => false],
        ];

        foreach ($keysToUpdate as $key => $options) {
            $oldValue = SystemSetting::getOption($key);
            $newValue = $validated[$key] ?? null;

            // If it's a secret key and it was sent as masked, keep the old value.
            if ($options['encrypt'] && $newValue !== null && str_contains($newValue, '••••••••')) {
                continue;
            }

            // If changed, save to database and track in audit
            if ($oldValue !== $newValue) {
                // If it is a boolean in request, cast it to string '1' or '0' for DB
                $dbValue = is_bool($newValue) ? ($newValue ? '1' : '0') : $newValue;
                SystemSetting::setOption($key, $dbValue, $options['encrypt']);

                $before[$key] = $options['encrypt'] ? '••••••••' : $oldValue;
                $after[$key] = $options['encrypt'] ? '••••••••' : $newValue;
            }
        }

        // Clear settings cache
        Cache::forget(self::CACHE_KEY);

        // Log audit event if anything changed
        if (! empty($after)) {
            $audit->handle(
                actor: $actor,
                target: $actor,
                action: 'update_integrations',
                before: $before,
                after: $after,
                reason: 'Admin updated integration settings',
                metadata: ['ip' => $request->ip()]
            );
        }

        return redirect()->back()->with('success', 'Pengaturan integrasi berhasil disimpan.');
    }

    /**
     * Test third-party API connection.
     */
    public function testConnection(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:midtrans,google',
            // Allow sending temporary unsaved credentials for testing
            'midtrans_mode' => 'nullable|in:sandbox,production',
            'midtrans_server_key' => 'nullable|string',
            'google_client_id' => 'nullable|string',
            'google_client_secret' => 'nullable|string',
            'google_redirect_uri' => 'nullable|string',
        ]);

        $type = $validated['type'];

        if ($type === 'midtrans') {
            $mode = $validated['midtrans_mode'] ?? SystemSetting::getOption('midtrans_mode', 'sandbox');
            $serverKey = $validated['midtrans_server_key'] ?? '';

            // Handle masked values (if not changed, get from DB)
            if (str_contains($serverKey, '••••••••') || empty($serverKey)) {
                $serverKey = (string) SystemSetting::getOption('midtrans_server_key', '');
            }

            $isProduction = $mode === 'production';
            $success = $this->testMidtrans($serverKey, $isProduction);

            return response()->json([
                'success' => $success,
                'message' => $success 
                    ? 'Koneksi ke Midtrans berhasil terhubung.' 
                    : 'Gagal menghubungkan ke Midtrans. Silakan periksa Server Key Anda.'
            ]);
        }

        if ($type === 'google') {
            $clientId = $validated['google_client_id'] ?? '';
            $clientSecret = $validated['google_client_secret'] ?? '';
            $redirectUri = $validated['google_redirect_uri'] ?? '';

            if (str_contains($clientId, '••••••••') || empty($clientId)) {
                $clientId = (string) SystemSetting::getOption('google_client_id', '');
            }
            if (str_contains($clientSecret, '••••••••') || empty($clientSecret)) {
                $clientSecret = (string) SystemSetting::getOption('google_client_secret', '');
            }
            if (empty($redirectUri)) {
                $redirectUri = (string) SystemSetting::getOption('google_redirect_uri', config('services.google.redirect', ''));
            }

            $success = $this->testGoogle($clientId, $clientSecret, $redirectUri);

            return response()->json([
                'success' => $success,
                'message' => $success 
                    ? 'Koneksi ke Google OAuth API berhasil terverifikasi.' 
                    : 'Gagal memverifikasi kredensial Google. Silakan periksa Client ID dan Client Secret Anda.'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Tipe integrasi tidak valid.'], 400);
    }

    /**
     * Helper to mask sensitive values.
     */
    private function maskValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (strlen($value) <= 8) {
            return '••••••••';
        }
        return substr($value, 0, 4) . '••••••••' . substr($value, -4);
    }

    /**
     * Send ping to Midtrans to verify connection.
     */
    private function testMidtrans(string $serverKey, bool $isProduction): bool
    {
        if (empty($serverKey)) {
            Log::warning('Midtrans test failed: Server Key is empty.');
            return false;
        }

        $baseUrl = $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(10)
                ->get($baseUrl . '/v2/KONEKTO-test-connection/status');

            $httpStatus = $response->status();
            $body = $response->json();
            $apiStatusCode = $body['status_code'] ?? null;

            // Authentication is successful if we get a 404 response (transaction not found).
            // Midtrans may return HTTP 200 with JSON status_code "404" or HTTP 404 directly.
            $isAuthorized = ($httpStatus === 404) || ($httpStatus === 200 && $apiStatusCode === '404');

            if (! $isAuthorized) {
                Log::warning('Midtrans test connection failed.', [
                    'status' => $httpStatus,
                    'body' => $body,
                    'is_production' => $isProduction
                ]);
            }

            return $isAuthorized;
        } catch (\Exception $e) {
            Log::error('Midtrans connection test failed with exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send dummy token request to Google OAuth to verify credentials.
     */
    private function testGoogle(string $clientId, string $clientSecret, string $redirectUri): bool
    {
        if (empty($clientId) || empty($clientSecret)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'authorization_code',
                    'code' => 'test-connection-code',
                    'redirect_uri' => $redirectUri,
                ]);

            $body = $response->json();
            $error = $body['error'] ?? '';

            // 'invalid_client' means bad client ID or secret.
            // 'invalid_grant' or similar means correct credentials but invalid code.
            return ! empty($error) && $error !== 'invalid_client';
        } catch (\Exception $e) {
            Log::error('Google connection test failed: ' . $e->getMessage());
            return false;
        }
    }
}
