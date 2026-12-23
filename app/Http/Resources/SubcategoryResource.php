<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Subcategory',
    properties: [
        new OA\Property(property: 'idgrupa', type: 'integer', example: 2),
        new OA\Property(property: 'den', type: 'string', example: 'MIERE', nullable: true),
    ],
)]
class SubcategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idgrupa' => $this->idgrupa,
            'den' => $this->den,
        ];
    }
}
