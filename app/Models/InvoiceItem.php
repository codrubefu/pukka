<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Invoice line from the existing ERP table.
 */
class InvoiceItem extends Model
{
    protected $table = 'dbo.trzdetfact';

    protected $primaryKey = 'idtrzf';

    public $timestamps = false;

    /**
     * Adds the unit of measure of the product as "um". Lines have no product id: the ERP
     * links them by clasa + grupa + art.
     *
     * @param  Builder<InvoiceItem>  $query
     */
    #[Scope]
    protected function withUnit(Builder $query): void
    {
        $query->addSelect(['um' => Product::query()
            ->select('dbo.genprod.um')
            ->whereColumn('dbo.genprod.clasa', 'dbo.trzdetfact.clasa')
            ->whereColumn('dbo.genprod.grupa', 'dbo.trzdetfact.grupa')
            ->whereColumn('dbo.genprod.art', 'dbo.trzdetfact.art')
            ->limit(1)]);
    }

    /**
     * The quantity without useless decimals, such as "1.000" for a thousand or "1,252".
     */
    public function printedQuantity(): string
    {
        return rtrim(rtrim(number_format((float) $this->cant, 3, ',', '.'), '0'), ',');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nrfact' => 'integer',
            'clasa' => RightTrimmed::class,
            'grupa' => RightTrimmed::class,
            'art' => RightTrimmed::class,
            'um' => RightTrimmed::class,
            'cant' => 'decimal:3',
            'preturon' => 'decimal:4',
            'cotatva' => 'decimal:2',
            'valoare' => 'decimal:2',
            'tva' => 'decimal:2',
            'data' => 'datetime',
        ];
    }
}
