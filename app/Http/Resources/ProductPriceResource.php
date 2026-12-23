<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProductPrice',
    properties: [
        new OA\Property(property: 'idpret', type: 'integer', example: 96407),
        new OA\Property(property: 'pret', type: 'string', example: '60.0000', description: 'Decimal as string', nullable: true),
        new OA\Property(property: 'pretdesc', type: 'string', example: '', nullable: true),
        new OA\Property(property: 'cf', type: 'boolean', example: true, nullable: true),
        new OA\Property(property: 'pretnir', type: 'boolean', example: true, nullable: true),
        new OA\Property(property: 'data', type: 'string', format: 'date-time', nullable: true),
    ],
)]
class ProductPriceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idpret' => $this->idpret,
            'pret' => $this->pret,
            'pretdesc' => $this->pretdesc,
            'cf' => $this->cf,
            'pretnir' => $this->pretnir,
            'data' => $this->data?->toIso8601String(),
        ];
    }
}
