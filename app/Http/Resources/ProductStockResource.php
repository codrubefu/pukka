<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Only the stock of a product. Wraps the product, because it may have no stock row.
 *
 * @mixin Product
 */
#[OA\Schema(
    schema: 'ProductStock',
    properties: [
        new OA\Property(property: 'stoc', type: 'string', example: '12.000', description: 'Available shop stock (stock minus reservations and sales of registers not closed yet), decimal as string; can be negative'),
    ],
)]
class ProductStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stoc' => $this->stoc ?? '0.000',
        ];
    }
}
