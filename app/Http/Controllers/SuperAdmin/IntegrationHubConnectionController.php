<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationHubConnection;
use App\Models\IntegrationPartner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IntegrationHubConnectionController extends Controller
{
    private const SYSTEMS = [
        'penjualan' => 'PenjualanApp',
        'rentaladhijasa' => 'RentalAdhijasa',
        'rentaldhyas' => 'RentalDhyas',
        'rentaldnd' => 'RentalDND',
    ];

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $connection = IntegrationHubConnection::create([
            'source_system' => $data['source_system'],
            'target_system' => $data['target_system'],
            'target_base_url' => isset($data['target_base_url']) ? rtrim($data['target_base_url'], '/') : null,
            'target_api_key' => $data['target_api_key'] ?? null,
            'permissions' => $this->permissions($data),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'config_version' => 1,
            'last_updated_by_hub_at' => now(),
        ]);

        $this->publishVersion($connection->source_system);

        return back()->with('success', 'Koneksi '.$connection->source_system.' → '.$connection->target_system.' berhasil ditambahkan.');
    }

    public function update(Request $request, IntegrationHubConnection $connection)
    {
        $data = $this->validated($request, $connection);
        $changes = [
            'target_base_url' => isset($data['target_base_url']) ? rtrim($data['target_base_url'], '/') : null,
            'permissions' => $this->permissions($data),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'config_version' => ((int) $connection->config_version) + 1,
            'last_updated_by_hub_at' => now(),
        ];

        if (!empty($data['target_api_key'])) {
            $changes['target_api_key'] = $data['target_api_key'];
        }

        $connection->update($changes);
        $this->publishVersion($connection->source_system);

        return back()->with('success', 'Konfigurasi koneksi berhasil diperbarui.');
    }

    public function destroy(IntegrationHubConnection $connection)
    {
        $source = $connection->source_system;
        $connection->update([
            'is_active' => false,
            'target_api_key' => null,
            'config_version' => ((int) $connection->config_version) + 1,
            'last_updated_by_hub_at' => now(),
        ]);
        $this->publishVersion($source);

        return back()->with('success', 'Koneksi dinonaktifkan. Riwayat konfigurasi tetap disimpan.');
    }

    private function validated(Request $request, ?IntegrationHubConnection $connection = null): array
    {
        $rules = [
            'target_base_url' => ['nullable', 'url', 'max:500'],
            'target_api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'can_request_accessories' => ['nullable', 'boolean'],
            'can_request_items' => ['nullable', 'boolean'],
            'can_provide_accessories' => ['nullable', 'boolean'],
            'can_provide_items' => ['nullable', 'boolean'],
        ];

        if (!$connection) {
            $source = $request->input('source_system');
            $target = $request->input('target_system');
            $rules['source_system'] = ['required', 'string', Rule::in(array_keys(self::SYSTEMS))];
            $rules['target_system'] = [
                'required',
                'string',
                Rule::in(array_keys(self::SYSTEMS)),
                Rule::notIn([$source]),
                Rule::unique('integration_hub_connections', 'target_system')
                    ->where(fn ($query) => $query->where('source_system', $source)),
            ];

            if ($source !== 'penjualan') {
                $rules['source_system'][] = Rule::exists('integration_partners', 'system_code');
            }
            if ($target !== 'penjualan') {
                $rules['target_system'][] = Rule::exists('integration_partners', 'system_code');
            }
        }

        return $request->validate($rules);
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

    private function publishVersion(string $sourceSystem): void
    {
        $partner = IntegrationPartner::where('system_code', $sourceSystem)->first();
        if ($partner) {
            $partner->increment('central_config_version');
            $partner->forceFill([
                'last_config_published_at' => now(),
                'enrollment_status' => 'pending',
            ])->save();
        }
    }
}
