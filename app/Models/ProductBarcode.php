<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Database\Factories\ProductBarcodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Product code from the existing ERP table. A product can have several, and
 * they mix real barcodes with short internal shop codes ("codint").
 */
class ProductBarcode extends Model
{
    /** @use HasFactory<ProductBarcodeFactory> */
    use HasFactory;

    protected $table = 'dbo.upc';

    protected $primaryKey = 'idupc';

    public $timestamps = false;

    /**
     * "idprod" is not a column of this table; Product::barcodes() joins it in.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'idprod' => 'integer',
            'upc' => RightTrimmed::class,
            'codint' => 'boolean',
        ];
    }
}
