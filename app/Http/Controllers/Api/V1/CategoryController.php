<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    /** Fresh for 5 minutes, then served stale for up to 5 more while it is refreshed. */
    private const CACHE_SECONDS = [300, 600];

    #[OA\Get(
        path: '/api/v1/categories',
        summary: 'List active categories with their active subcategories (paginated)',
        security: [['bearerAuth' => []]],
        tags: ['Categories'],
        parameters: [
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15, maximum: 100, minimum: 1)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1, minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Category')),
                new OA\Property(property: 'links', type: 'object'),
                new OA\Property(property: 'meta', type: 'object'),
            ])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        $page = Paginator::resolveCurrentPage();

        $categories = Cache::flexible('categories', self::CACHE_SECONDS, fn (): array => $this->activeCategories());

        return JsonResource::collection((new LengthAwarePaginator(
            array_slice($categories, ($page - 1) * $perPage, $perPage),
            count($categories),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString());
    }

    /**
     * All active categories as CategoryResource output. Plain arrays, because the
     * cache does not unserialize objects (see "serializable_classes").
     *
     * @return list<array<string, mixed>>
     */
    private function activeCategories(): array
    {
        $categories = Category::query()
            ->select(['idclasa', 'den'])
            ->active()
            ->with(['subcategories' => fn (BelongsToMany $query) => $query
                ->select(['dbo.grpprod.idgrupa', 'dbo.grpprod.den'])
                ->active()
                ->orderBy('dbo.grpprod.den')
                ->orderBy('dbo.grpprod.idgrupa')])
            ->orderBy('den')
            ->orderBy('idclasa')
            ->get();

        return json_decode(CategoryResource::collection($categories)->toJson(), true);
    }
}
