<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Database\Factories\ProductPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Product price from the existing ERP table. A product can have several.
 */
class ProductPrice extends Model
{
    /** @use HasFactory<ProductPriceFactory> */
    use HasFactory;

    protected $table = 'dbo.pret';

    protected $primaryKey = 'idpret';

    public $timestamps = false;

    /**
     * "idprod" is not a column of this table; Product::prices() joins it in.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'idprod' => 'integer',
            'pret' => 'decimal:4',
            'pretdesc' => RightTrimmed::class,
            'cf' => 'boolean',
            'pretnir' => 'boolean',
            'data' => 'datetime',
        ];
    }
}
