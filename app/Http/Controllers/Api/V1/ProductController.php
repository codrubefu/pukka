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
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    /** Higher than for other lists, so the whole catalogue can be exported within the rate limit. */
    private const MAX_PER_PAGE = 500;

    #[OA\Get(
        path: '/api/v1/products',
        summary: 'Export active products with their stock and all their prices (paginated); filters are combined with AND',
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

        $products = $this->activeProducts()
            ->when($request->has('idclasa'), fn (Builder $query) => $query
                ->whereIn('clasa', Category::query()->select('den')->whereKey($request->validated('idclasa'))))
            ->when($request->has('idgrupa'), fn (Builder $query) => $query
                ->whereIn('grupa', Subcategory::query()->select('den')->whereKey($request->validated('idgrupa'))))
            ->when($request->has('clasa'), fn (Builder $query) => $query->where('clasa', $request->validated('clasa')))
            ->when($request->has('grupa'), fn (Builder $query) => $query->where('grupa', $request->validated('grupa')))
            ->when($request->boolean('stoc'), fn (Builder $query) => $query->inStock())
            ->orderBy('idprod')
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/api/v1/products/{idprod}',
        summary: 'Get one active product with its stock and all its prices',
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
            ->with([
                'stock' => fn (HasOne $query) => $query
                    ->select(['dbo.genprod.idprod', 'dbo.detprod.iddetprod', 'dbo.detprod.disponibil']),
            ])
            ->findOrFail($product));
    }

    /**
     * Active products with the columns, stock and prices that ProductResource needs.
     *
     * @return Builder<Product>
     */
    private function activeProducts(): Builder
    {
        return Product::query()
            ->select([
                'idprod', 'clasa', 'grupa', 'art', 'desc1', 'desc2', 'um', 'upc',
                'tax1', 'tax2', 'valuta', 'tip', 'activ', 'webdesc',
            ])
            ->active()
            ->with([
                'stock' => fn (HasOne $query) => $query
                    ->select(['dbo.genprod.idprod', 'dbo.detprod.iddetprod', 'dbo.detprod.disponibil']),
                'prices' => fn (HasMany $query) => $query
                    ->select([
                        'dbo.genprod.idprod', 'dbo.pret.idpret', 'dbo.pret.pret', 'dbo.pret.pretdesc',
                        'dbo.pret.cf', 'dbo.pret.pretnir', 'dbo.pret.data',
                    ])
                    ->orderBy('dbo.pret.idpret'),
            ]);
    }
}
