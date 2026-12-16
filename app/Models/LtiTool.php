<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'client_id', 'deployment_id', 'oidc_login_url', 'launch_url', 'jwks_url', 'public_key', 'scopes', 'is_active'])]
class LtiTool extends Model
{
    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(LtiLineItem::class);
    }
}
