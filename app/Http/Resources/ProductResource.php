<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Product',
    properties: [
        new OA\Property(property: 'idprod', type: 'integer', example: 92964),
        new OA\Property(property: 'clasa', type: 'string', example: 'INGHETATA', nullable: true),
        new OA\Property(property: 'grupa', type: 'string', example: 'BIO NATURAL', nullable: true),
        new OA\Property(property: 'art', type: 'string', example: 'ING MATCHA BIO VEGAN120ML', nullable: true),
        new OA\Property(property: 'desc1', type: 'string', example: 'ING MATCHA BIO VEGAN120ML', nullable: true),
        new OA\Property(property: 'desc2', type: 'string', example: '', nullable: true),
        new OA\Property(property: 'um', type: 'string', example: 'BUC', nullable: true),
        new OA\Property(property: 'upc', type: 'string', nullable: true),
        new OA\Property(property: 'ean', type: 'array', items: new OA\Items(type: 'string'), example: ['8003938009420'], description: 'All EAN/UPC barcodes (8, 12, 13 or 14 digits), those marked internal in the ERP last; empty if there are none'),
        new OA\Property(property: 'tax1', type: 'string', example: '0.0000', description: 'Decimal as string', nullable: true),
        new OA\Property(property: 'tax2', type: 'string', example: '0.1100', description: 'Decimal as string', nullable: true),
        new OA\Property(property: 'valuta', type: 'string', example: 'RON', nullable: true),
        new OA\Property(property: 'tip', type: 'string', example: 'Produs Finit', nullable: true),
        new OA\Property(property: 'activ', type: 'boolean', example: true),
        new OA\Property(property: 'webdesc', type: 'string', nullable: true),
        new OA\Property(property: 'stoc', type: 'string', example: '12.000', description: 'Available shop stock (stock minus reservations), decimal as string; can be negative'),
        new OA\Property(property: 'preturi', type: 'array', items: new OA\Items(ref: '#/components/schemas/ProductPrice')),
    ],
)]
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idprod' => $this->idprod,
            'clasa' => $this->clasa,
            'grupa' => $this->grupa,
            'art' => $this->art,
            'desc1' => $this->desc1,
            'desc2' => $this->desc2,
            'um' => $this->um,
            'upc' => $this->upc,
            'ean' => $this->eanCodes(),
            'tax1' => $this->tax1,
            'tax2' => $this->tax2,
            'valuta' => $this->valuta,
            'tip' => $this->tip,
            'activ' => $this->activ,
            'webdesc' => $this->webdesc,
            'stoc' => $this->stoc ?? '0.000',
            'preturi' => ProductPriceResource::collection($this->whenLoaded('prices')),
        ];
    }
}
