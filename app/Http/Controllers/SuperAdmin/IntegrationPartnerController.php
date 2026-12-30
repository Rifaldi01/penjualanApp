<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationPartner;
use App\Models\IntegrationHubConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IntegrationPartnerController extends Controller
{
    private const SYSTEMS = [
        'rentaladhijasa' => 'RentalAdhijasa',
        'rentaldhyas' => 'RentalDhyas',
        'rentaldnd' => 'RentalDnd',
    ];

    public function index()
    {
        return view('superadmin.integrations.index', [
            'partners' => IntegrationPartner::orderBy('name')->get(),
            'connections' => IntegrationHubConnection::orderBy('source_system')->orderBy('target_system')->get(),
            'systems' => self::SYSTEMS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'system_code' => ['required', 'string', Rule::in(array_keys(self::SYSTEMS)), 'unique:integration_partners,system_code'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'remote_api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'can_request_accessories' => ['nullable', 'boolean'],
            'can_request_items' => ['nullable', 'boolean'],
            'can_provide_accessories' => ['nullable', 'boolean'],
            'can_provide_items' => ['nullable', 'boolean'],
            'central_management_enabled' => ['nullable', 'boolean'],
        ]);

        $plainKey = 'pen_' . Str::random(64);
        $partner = IntegrationPartner::create([
            'system_code' => $data['system_code'],
            'name' => self::SYSTEMS[$data['system_code']],
            'base_url' => isset($data['base_url']) ? rtrim($data['base_url'], '/') : null,
            'api_key' => $plainKey,
            'api_key_hash' => hash('sha256', $plainKey),
            'remote_api_key' => $data['remote_api_key'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'permissions' => $this->permissions($data),
            'enrollment_status' => 'pending',
            'central_management_enabled' => false,
            'last_config_published_at' => now(),
        ]);

        return redirect()->route('superadmin.integrations.index')
            ->with('new_integration_key', $plainKey)
            ->with('success', $partner->name . ' berhasil didaftarkan. API Key PenjualanApp tersimpan terenkripsi dan dapat dilihat kembali di halaman ini.');
    }

    public function update(Request $request, IntegrationPartner $integration)
    {
        $data = $request->validate([
            'base_url' => ['nullable', 'url', 'max:500'],
            'remote_api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'can_request_accessories' => ['nullable', 'boolean'],
            'can_request_items' => ['nullable', 'boolean'],
            'can_provide_accessories' => ['nullable', 'boolean'],
            'can_provide_items' => ['nullable', 'boolean'],
        ]);

        $changes = [
            'base_url' => isset($data['base_url']) ? rtrim($data['base_url'], '/') : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'permissions' => $this->permissions($data),
            'central_management_enabled' => (bool) ($data['central_management_enabled'] ?? false),
            'central_config_version' => ((int) $integration->central_config_version) + 1,
            'last_config_published_at' => now(),
            'enrollment_status' => 'pending',
        ];
        if (!empty($data['remote_api_key'])) {
            $changes['remote_api_key'] = $data['remote_api_key'];
        }
        $integration->update($changes);

        return back()->with('success', 'Pengaturan koneksi ' . $integration->name . ' diperbarui.');
    }

    public function regenerateKey(IntegrationPartner $integration)
    {
        $plainKey = 'pen_' . Str::random(64);
        $integration->update([
            'api_key' => $plainKey,
            'api_key_hash' => hash('sha256', $plainKey),
            'central_config_version' => ((int) $integration->central_config_version) + 1,
            'last_config_published_at' => now(),
            'enrollment_status' => 'pending',
        ]);

        return back()->with('new_integration_key', $plainKey)
            ->with('success', 'API Key PenjualanApp baru berhasil dibuat dan tersimpan terenkripsi. Key lama langsung tidak berlaku.');
    }

    public function testConnection(IntegrationPartner $integration)
    {
        abort_unless($integration->is_active, 409, 'Aktifkan koneksi sebelum melakukan pengujian.');
        abort_if(blank($integration->base_url) || blank($integration->remote_api_key), 422, 'Base URL dan API Key aplikasi tujuan wajib diisi.');

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Integration-Key' => $integration->remote_api_key])
                ->timeout(12)
                ->get(rtrim($integration->base_url, '/') . '/api/integration/v1/catalog');

            if (!$response->successful()) {
                return back()->with('error', 'Koneksi gagal. Aplikasi tujuan merespons HTTP ' . $response->status() . '.');
            }

            if ($response->json('system') !== 'rental') {
                return back()->with('error', 'Koneksi merespons, tetapi API tujuan bukan katalog aplikasi Rental yang kompatibel.');
            }

            $integration->update(['last_connected_at' => now()]);
            return back()->with('success', 'Koneksi ke ' . $integration->name . ' berhasil. API katalog dapat diakses.');
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('error', 'Koneksi gagal. Periksa URL, API Key, dan ketersediaan server tujuan.');
        }
    }

    private function permissions(array $data): array
    {
        return [
            'request_accessories' => (bool) ($data['can_request_accessories'] ?? false),
            'request_items' => (bool) ($data['can_request_items'] ?? false),
            'provide_accessories' => (bool) ($data['can_provide_accessories'] ?? false),
            'provide_items' => (bool) ($data['can_provide_items'] ?? false),
        ];
    }
}
