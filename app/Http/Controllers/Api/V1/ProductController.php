<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\IndexProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductStockResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    /** Higher than for other lists, so the whole catalogue can be exported within the rate limit. */
    private const MAX_PER_PAGE = 500;

    /** Only the total is cached; products, stock and prices are always read live. */
    private const TOTAL_CACHE_SECONDS = 60;

    #[OA\Get(
        path: '/api/v1/products',
        summary: 'Export active products with their stock, EAN codes and all their prices (paginated); filters are combined with AND',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'idclasa', in: 'query', required: false, description: 'Class id from /categories', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idgrupa', in: 'query', required: false, description: 'Group id (subcategory) from /categories', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'clasa', in: 'query', required: false, description: 'Exact class name, case-insensitive', schema: new OA\Schema(type: 'string', maxLength: 30)),
            new OA\Parameter(name: 'grupa', in: 'query', required: false, description: 'Exact group name, case-insensitive', schema: new OA\Schema(type: 'string', maxLength: 20)),
            new OA\Parameter(name: 'stoc', in: 'query', required: false, description: '1 = only products with more than 1 in available shop stock; 0 = all products', schema: new OA\Schema(type: 'integer', default: 0, enum: [0, 1])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15, maximum: 500, minimum: 1)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1, minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
                new OA\Property(property: 'links', type: 'object'),
                new OA\Property(property: 'meta', type: 'object'),
            ])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        $page = Paginator::resolveCurrentPage();

        $matching = Product::query()
            ->active()
            ->when($request->has('idclasa'), fn (Builder $query) => $query
                ->whereIn('clasa', Category::query()->select('den')->whereKey($request->validated('idclasa'))))
            ->when($request->has('idgrupa'), fn (Builder $query) => $query
                ->whereIn('grupa', Subcategory::query()->select('den')->whereKey($request->validated('idgrupa'))))
            ->when($request->has('clasa'), fn (Builder $query) => $query->where('clasa', $request->validated('clasa')))
            ->when($request->has('grupa'), fn (Builder $query) => $query->where('grupa', $request->validated('grupa')))
            ->when($request->boolean('stoc'), fn (Builder $query) => $query->inStock());

        $total = Cache::remember(
            'products.total.'.hash('xxh128', serialize([$request->validated(), config('erp.stock_gest')])),
            self::TOTAL_CACHE_SECONDS,
            fn (): int => $matching->count(),
        );

        // Pick the ids of the page first, so the wide rows are read only for those products.
        $pageIds = $matching->clone()->select('idprod')->orderBy('idprod')->forPage($page, $perPage);

        $products = (new LengthAwarePaginator(
            $this->activeProducts()->whereIn('idprod', $pageIds)->orderBy('idprod')->get(),
            $total,
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString();

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/api/v1/products/{idprod}',
        summary: 'Get one active product with its stock, EAN codes and all its prices',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'idprod', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 92964)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function show(string $product): ProductResource
    {
        return new ProductResource($this->activeProducts()->findOrFail($product));
    }

    #[OA\Get(
        path: '/api/v1/products/stock/{idprod}',
        summary: 'Get only the stock of one active product',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'idprod', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 92964)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/ProductStock')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function stock(string $product): ProductStockResource
    {
        return new ProductStockResource(Product::query()
            ->select('idprod')
            ->active()
            ->withStock()
            ->findOrFail($product));
    }

    /**
     * Active products with the columns, stock, prices and barcodes that ProductResource needs.
     *
     * @return Builder<Product>
     */
    private function activeProducts(): Builder
    {
        return Product::query()
            ->select(['idprod', 'tax1', 'tax2', 'activ'])
            // The ERP pads these with spaces ("webdesc" up to 500 characters), most of the data
            // on a large page. Trim them in SQL Server instead of sending the padding.
            ->selectRaw(implode(', ', array_map(
                fn (string $column): string => "rtrim([{$column}]) as [{$column}]",
                ['clasa', 'grupa', 'art', 'desc1', 'desc2', 'um', 'upc', 'valuta', 'tip', 'webdesc'],
            )))
            ->withStock()
            ->active()
            ->with([
                'prices' => fn (HasMany $query) => $query
                    ->select([
                        'dbo.genprod.idprod', 'dbo.pret.idpret', 'dbo.pret.pret', 'dbo.pret.pretdesc',
                        'dbo.pret.cf', 'dbo.pret.pretnir', 'dbo.pret.data',
                    ])
                    ->orderBy('dbo.pret.idpret'),
                'barcodes' => fn (HasMany $query) => $query
                    ->select(['dbo.genprod.idprod', 'dbo.upc.idupc', 'dbo.upc.upc'])
                    ->orderBy('dbo.upc.codint')
                    ->orderBy('dbo.upc.idupc'),
            ]);
    }
}
