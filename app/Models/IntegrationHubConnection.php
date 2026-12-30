<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationHubConnection extends Model
{
    protected $guarded = [];

    protected $casts = [
        'target_api_key' => 'encrypted',
        'permissions' => 'array',
        'is_active' => 'boolean',
        'config_version' => 'integer',
        'last_updated_by_hub_at' => 'datetime',
    ];

    public function allows(string $permission): bool
    {
        return $this->is_active && (bool) data_get($this->permissions, $permission, false);
    }
}
