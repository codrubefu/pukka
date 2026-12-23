<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Category',
    properties: [
        new OA\Property(property: 'idclasa', type: 'integer', example: 1),
        new OA\Property(property: 'den', type: 'string', example: 'APICOLA', nullable: true),
        new OA\Property(property: 'subcategorii', type: 'array', items: new OA\Items(ref: '#/components/schemas/Subcategory')),
    ],
)]
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idclasa' => $this->idclasa,
            'den' => $this->den,
            'subcategorii' => SubcategoryResource::collection($this->whenLoaded('subcategories')),
        ];
    }
}
