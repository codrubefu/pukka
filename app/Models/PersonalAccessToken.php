<?php

namespace App\Models;

use App\Models\Concerns\UsesAppSchema;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use UsesAppSchema;
}
