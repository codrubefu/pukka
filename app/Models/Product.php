<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\JoinClause;

/**
 * Product from the existing ERP table.
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $table = 'dbo.genprod';

    protected $primaryKey = 'idprod';

    public $timestamps = false;

    /**
     * Prices have no product id: the ERP links them by clasa + grupa + art. The
     * join lets SQL Server match those and gives each price its product's idprod.
     *
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'dbo.genprod.idprod', 'idprod')
            ->join('dbo.genprod', fn (JoinClause $join) => $join
                ->on('dbo.genprod.clasa', '=', 'dbo.pret.clasa')
                ->on('dbo.genprod.grupa', '=', 'dbo.pret.grupa')
                ->on('dbo.genprod.art', '=', 'dbo.pret.art'));
    }

    /**
     * Stock in the configured warehouse, linked like the prices.
     *
     * @return HasOne<ProductStock, $this>
     */
    public function stock(): HasOne
    {
        return $this->hasOne(ProductStock::class, 'dbo.genprod.idprod', 'idprod')
            ->join('dbo.genprod', fn (JoinClause $join) => $join
                ->on('dbo.genprod.clasa', '=', 'dbo.detprod.clasa')
                ->on('dbo.genprod.grupa', '=', 'dbo.detprod.grupa')
                ->on('dbo.genprod.art', '=', 'dbo.detprod.art'))
            ->where('dbo.detprod.gest', config('erp.stock_gest'));
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('activ'), true);
    }

    /**
     * Products with more than 1 available in the configured warehouse. Does not
     * use whereHas('stock'): that relation joins dbo.genprod again, which would
     * hide the outer product from the subquery.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function inStock(Builder $query): void
    {
        $query->whereExists(ProductStock::query()
            ->whereColumn('dbo.detprod.clasa', 'dbo.genprod.clasa')
            ->whereColumn('dbo.detprod.grupa', 'dbo.genprod.grupa')
            ->whereColumn('dbo.detprod.art', 'dbo.genprod.art')
            ->where('dbo.detprod.gest', config('erp.stock_gest'))
            ->where('dbo.detprod.disponibil', '>', 1));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clasa' => RightTrimmed::class,
            'grupa' => RightTrimmed::class,
            'art' => RightTrimmed::class,
            'desc1' => RightTrimmed::class,
            'desc2' => RightTrimmed::class,
            'um' => RightTrimmed::class,
            'upc' => RightTrimmed::class,
            'tax1' => 'decimal:4',
            'tax2' => 'decimal:4',
            'valuta' => RightTrimmed::class,
            'tip' => RightTrimmed::class,
            'activ' => 'boolean',
            'webdesc' => RightTrimmed::class,
        ];
    }
}
