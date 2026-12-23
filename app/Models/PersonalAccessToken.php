<?php

namespace App\Models;

use App\Models\Concerns\UsesAppSchema;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use UsesAppSchema;

    private const LAST_USED_AT_INTERVAL_MINUTES = 5;

    /**
     * Sanctum saves "last_used_at" on every request. Skip that write while the
     * stored value is recent, to save a round trip to SQL Server.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if ($this->exists
            && array_keys($this->getDirty()) === ['last_used_at']
            && $this->getOriginal('last_used_at')?->gt(now()->subMinutes(self::LAST_USED_AT_INTERVAL_MINUTES))) {
            $this->discardChanges();

            return true;
        }

        return parent::save($options);
    }
}
