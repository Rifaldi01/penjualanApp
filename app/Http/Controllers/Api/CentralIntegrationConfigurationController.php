<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentralIntegrationConfigurationController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        abort_unless($partner, 403, 'Central configuration requires a registered application identity.');

        $connections = \App\Models\IntegrationHubConnection::query()
            ->where('source_system', $partner->system_code)
            ->orderBy('target_system')
            ->get()
            ->map(fn ($connection) => [
                'target_system' => $connection->target_system,
                'base_url' => $connection->target_base_url,
                'api_key' => $connection->is_active ? $connection->target_api_key : null,
                'active' => (bool) $connection->is_active,
                'config_version' => (int) $connection->config_version,
                'permissions' => $connection->permissions ?? [],
                'updated_at' => $connection->last_updated_by_hub_at?->toISOString(),
            ])->values();

        return response()->json([
            'hub' => 'penjualan',
            'system_code' => $partner->system_code,
            'active' => (bool) $partner->is_active,
            'central_management_enabled' => (bool) $partner->central_management_enabled,
            'config_version' => (int) $partner->central_config_version,
            'permissions' => $partner->permissions ?? [],
            'connections' => $connections,
            'published_at' => $partner->last_config_published_at?->toISOString(),
            'server_time' => now()->toISOString(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        abort_unless($partner, 403, 'Central heartbeat requires a registered application identity.');

        $data = $request->validate([
            'applied_config_version' => ['nullable', 'integer', 'min:0'],
            'app_version' => ['nullable', 'string', 'max:80'],
            'health' => ['nullable', 'string', 'in:healthy,degraded'],
        ]);

        $appliedVersion = (int) ($data['applied_config_version'] ?? 0);
        $acknowledged = $appliedVersion === (int) $partner->central_config_version;

        $partner->forceFill([
            'last_connected_at' => now(),
            'last_heartbeat_at' => now(),
            'remote_config_version' => $appliedVersion,
            'remote_app_version' => $data['app_version'] ?? $partner->remote_app_version,
            'remote_health' => $data['health'] ?? 'unknown',
            'last_config_acknowledged_at' => $acknowledged ? now() : $partner->last_config_acknowledged_at,
            'enrollment_status' => !$partner->is_active ? 'inactive' : ($acknowledged ? 'active' : 'pending'),
        ])->save();

        return response()->json([
            'accepted' => true,
            'system_code' => $partner->system_code,
            'central_config_version' => (int) $partner->central_config_version,
            'applied_config_version' => $appliedVersion,
            'configuration_current' => $acknowledged,
            'server_time' => now()->toISOString(),
        ]);
    }

    public function acknowledge(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        abort_unless($partner, 403, 'Central acknowledgement requires a registered application identity.');

        $data = $request->validate([
            'config_version' => ['required', 'integer', 'min:1'],
        ]);

        abort_unless(
            (int) $data['config_version'] === (int) $partner->central_config_version,
            409,
            'Configuration version is no longer current.'
        );

        $partner->forceFill([
            'remote_config_version' => (int) $data['config_version'],
            'last_config_acknowledged_at' => now(),
            'last_heartbeat_at' => now(),
            'enrollment_status' => $partner->is_active ? 'active' : 'inactive',
        ])->save();

        return response()->json([
            'accepted' => true,
            'system_code' => $partner->system_code,
            'config_version' => (int) $partner->central_config_version,
        ]);
    }
}
