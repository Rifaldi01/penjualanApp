<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationPartner extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'remote_api_key' => 'encrypted',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'last_connected_at' => 'datetime',
        ];
    }

    public function allows(string $permission): bool
    {
        return $this->is_active && (bool) data_get($this->permissions, $permission, false);
    }
}
