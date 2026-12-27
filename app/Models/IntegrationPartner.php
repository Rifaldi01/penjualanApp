<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class IntegrationPartner extends Model
{
    protected $guarded = [];

    /**
     * Laravel 9 uses the $casts property.
     * The casts() method is not recognized by this Laravel version,
     * which caused the permissions array to be sent to SQL as an array.
     */
    protected $casts = [
        'remote_api_key' => 'encrypted',
        'permissions' => 'array',
        'is_active' => 'boolean',
        'last_connected_at' => 'datetime',
    ];

    public function allows(string $permission): bool
    {
        return $this->is_active && (bool) data_get($this->permissions, $permission, false);
    }
}
