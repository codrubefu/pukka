<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Illuminate\Database\Eloquent\Model;

/**
 * The person who issues the invoices, from the existing ERP table.
 *
 * The SQL account of the application may read only the columns below, so never select all of them.
 */
class Employee extends Model
{
    public const INVOICE_COLUMNS = ['idpersonal', 'nume', 'prenume', 'cnp'];

    protected $table = 'dbo.personal';

    protected $primaryKey = 'idpersonal';

    public $timestamps = false;

    public function fullName(): string
    {
        return trim("{$this->nume} {$this->prenume}");
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'idpersonal' => 'integer',
            'nume' => RightTrimmed::class,
            'prenume' => RightTrimmed::class,
            'cnp' => RightTrimmed::class,
        ];
    }
}
