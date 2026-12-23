<?php

namespace App\Models;

use Database\Factories\ProductStockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Product stock from the existing ERP table, with one row per product and
 * warehouse ("gest").
 */
class ProductStock extends Model
{
    /** @use HasFactory<ProductStockFactory> */
    use HasFactory;

    protected $table = 'dbo.detprod';

    protected $primaryKey = 'iddetprod';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'disponibil' => 'decimal:3',
        ];
    }
}
