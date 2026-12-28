<?php

namespace App\Models;

use Database\Factories\StockCostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stock layer from the existing ERP table: what is left of one delivery, with its
 * unit cost. The layers of a product add up to its stock in dbo.detprod.
 *
 * "cantstoc" is computed by the database (cantin - cantout) and cannot be written.
 */
class StockCost extends Model
{
    /** @use HasFactory<StockCostFactory> */
    use HasFactory;

    protected $table = 'dbo.stoccost';

    protected $primaryKey = 'idstoccost';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantout' => 'decimal:3',
            'cantstoc' => 'decimal:3',
            'cost' => 'decimal:4',
            'datacost' => 'datetime',
            'data' => 'datetime',
        ];
    }
}
