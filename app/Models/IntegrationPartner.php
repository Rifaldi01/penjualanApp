<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationPartner extends Model
{
    protected $guarded = [];

    protected $casts = [
        'api_key' => 'encrypted',
        'remote_api_key' => 'encrypted',
        'permissions' => 'array',
        'is_active' => 'boolean',
        'central_management_enabled' => 'boolean',
        'central_management_enabled' => 'boolean',
        'last_connected_at' => 'datetime',
        'last_config_published_at' => 'datetime',
        'last_config_acknowledged_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'central_config_version' => 'integer',
        'remote_config_version' => 'integer',
    ];

    public function allows(string $permission): bool
    {
        return $this->is_active && (bool) data_get($this->permissions, $permission, false);
    }
}
