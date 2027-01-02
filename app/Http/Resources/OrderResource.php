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
        new OA\Property(property: 'nrfact', type: 'integer', example: 11698, description: 'Invoice id; null for an in-shop order', nullable: true),
        new OA\Property(property: 'nrfactspec', type: 'string', example: 'FA120260101699', description: 'Printed invoice number; null for an in-shop order', nullable: true),
        new OA\Property(property: 'nrcmd', type: 'string', example: 'WEB-1001'),
        new OA\Property(property: 'idcl', type: 'integer', example: 843, description: 'Client id; null for an in-shop order of a client who is not in the ERP', nullable: true),
        new OA\Property(property: 'stotalron', type: 'string', example: '40.54', description: 'Total without VAT, decimal as string'),
        new OA\Property(property: 'tva', type: 'string', example: '4.46', description: 'Decimal as string'),
        new OA\Property(property: 'totalron', type: 'string', example: '45.00', description: 'Total with VAT, decimal as string'),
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
