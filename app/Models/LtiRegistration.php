<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<int, string> $deployment_ids
 */
#[Fillable([
    'name',
    'client_id',
    'platform_issuer',
    'platform_oidc_authentication_url',
    'platform_jwks_url',
    'deployment_ids',
    'is_active',
])]
class LtiRegistration extends Model
{
    protected function casts(): array
    {
        return [
            'deployment_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
