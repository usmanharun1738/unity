<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kid', 'algorithm', 'public_key', 'private_key', 'is_active'])]
class LtiPlatformKey extends Model
{
    protected function casts(): array
    {
        return [
            'private_key' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }
}
