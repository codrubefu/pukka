<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * An order is stored in the ERP as an invoice.
 *
 * @mixin Invoice
 */
#[OA\Schema(
    schema: 'Order',
    properties: [
        new OA\Property(property: 'nrfact', type: 'integer', example: 11698, description: 'Invoice id'),
        new OA\Property(property: 'nrfactspec', type: 'string', example: 'FA120260101699', description: 'Printed invoice number'),
        new OA\Property(property: 'nrcmd', type: 'string', example: 'WEB-1001'),
        new OA\Property(property: 'idcl', type: 'integer', example: 843, description: 'Client id'),
        new OA\Property(property: 'stotalron', type: 'string', example: '32.43', description: 'Total without VAT, decimal as string'),
        new OA\Property(property: 'tva', type: 'string', example: '3.57', description: 'Decimal as string'),
        new OA\Property(property: 'totalron', type: 'string', example: '36.00', description: 'Total with VAT, decimal as string'),
        new OA\Property(property: 'produse', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItem')),
    ],
)]
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'nrfact' => $this->nrfact,
            'nrfactspec' => $this->nrfactspec,
            'nrcmd' => $this->nrcmd,
            'idcl' => $this->idcl,
            'stotalron' => $this->stotalron,
            'tva' => $this->tva,
            'totalron' => $this->totalron,
            'produse' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
