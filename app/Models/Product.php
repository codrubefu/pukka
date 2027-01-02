<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;

/**
 * Product from the existing ERP table.
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Available stock minus the unclosed sales; needs joinUnclosedSales() in the outer query. */
    private const CURRENT_STOCK = 'dbo.detprod.disponibil - isnull(unclosed_sales.sold_cant, 0)';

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
     * All codes of the product, internal ones included, linked like the prices.
     *
     * @return HasMany<ProductBarcode, $this>
     */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'dbo.genprod.idprod', 'idprod')
            ->join('dbo.genprod', fn (JoinClause $join) => $join
                ->on('dbo.genprod.clasa', '=', 'dbo.upc.clasa')
                ->on('dbo.genprod.grupa', '=', 'dbo.upc.grupa')
                ->on('dbo.genprod.art', '=', 'dbo.upc.art'));
    }

    /**
     * The distinct codes in an EAN/UPC format (8, 12, 13 or 14 digits). The format
     * decides, not "codint": the ERP also marks some real EAN codes as internal.
     *
     * @return list<string>
     */
    public function eanCodes(): array
    {
        return $this->barcodes
            ->map(fn (ProductBarcode $barcode): string => trim((string) $barcode->upc))
            ->filter(fn (string $code): bool => preg_match('/^(\d{8}|\d{12,14})$/', $code) === 1)
            ->unique()
            ->values()
            ->all();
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
     * Products with more than 1 available in the configured warehouse.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function inStock(Builder $query): void
    {
        $this->joinUnclosedSales($query);

        $query->whereExists($this->warehouseStock()->whereRaw(self::CURRENT_STOCK.' > 1'));
    }

    /**
     * Adds the available stock as "stoc", in the same query to save a round trip.
     * It can be negative: the registers can sell more than the ERP has in stock.
     * It is null for a product without a row in the configured warehouse.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withStock(Builder $query): void
    {
        $this->joinUnclosedSales($query);

        $query->addSelect(['stoc' => $this->warehouseStock()->selectRaw(self::CURRENT_STOCK)->limit(1)]);
    }

    /**
     * Joins what each product sold on receipts the ERP has not taken out of the stock yet.
     *
     * The sales are added up once for all products: dbo.trzdetcf has no index for them, so
     * a subquery per product would read the whole table for each one.
     *
     * @param  Builder<Product>  $query
     */
    private function joinUnclosedSales(Builder $query): void
    {
        $sales = ReceiptItem::query()
            ->unclosed()
            ->selectRaw('art as sold_art, sum(cant) as sold_cant')
            ->groupBy('art');

        $query->leftJoinSub($sales, 'unclosed_sales', 'unclosed_sales.sold_art', '=', 'dbo.genprod.art');
    }

    /**
     * Stock rows in the configured warehouse of the product in the outer query,
     * linked by clasa + grupa + art like the prices.
     *
     * @return Builder<ProductStock>
     */
    private function warehouseStock(): Builder
    {
        return ProductStock::query()
            ->whereColumn('dbo.detprod.clasa', 'dbo.genprod.clasa')
            ->whereColumn('dbo.detprod.grupa', 'dbo.genprod.grupa')
            ->whereColumn('dbo.detprod.art', 'dbo.genprod.art')
            ->where('dbo.detprod.gest', config('erp.stock_gest'));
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
            'stoc' => 'decimal:3',
        ];
    }
}
