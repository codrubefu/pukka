<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Illuminate\Database\Eloquent\Model;

/**
 * The seller on the invoices, from the existing ERP table.
 *
 * That table also holds passwords and the SQL account of the application may read only
 * the columns below, so never select all of them.
 */
class Company extends Model
{
    public const INVOICE_COLUMNS = [
        'idfirma', 'den', 'cnpcui', 'nrc', 'capitalsoc', 'adresa1', 'adresa2', 'oras', 'judet', 'tel', 'fax', 'email',
        'banca1', 'iban1', 'banca2', 'iban2', 'serie', 'endfact1', 'tvainc',
    ];

    protected $table = 'dbo.company';

    protected $primaryKey = 'idfirma';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...array_fill_keys(self::INVOICE_COLUMNS, RightTrimmed::class),
            'idfirma' => 'integer',
            'tvainc' => 'boolean',
        ];
    }
}
