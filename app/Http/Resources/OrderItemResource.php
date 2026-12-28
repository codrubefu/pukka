<?php

namespace App\Http\Resources;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @mixin InvoiceItem
 */
#[OA\Schema(
    schema: 'OrderItem',
    properties: [
        new OA\Property(property: 'clasa', type: 'string', example: 'LACTATE'),
        new OA\Property(property: 'grupa', type: 'string', example: 'IAURT'),
        new OA\Property(property: 'art', type: 'string', example: 'SKYR NATUR BIO'),
        new OA\Property(property: 'cant', type: 'string', example: '2.000', description: 'Decimal as string'),
        new OA\Property(property: 'preturon', type: 'string', example: '16.2162', description: 'Unit price without VAT, decimal as string'),
        new OA\Property(property: 'cotatva', type: 'string', example: '0.11', description: 'VAT rate, decimal as string'),
        new OA\Property(property: 'valoare', type: 'string', example: '32.43', description: 'Line value without VAT, decimal as string'),
        new OA\Property(property: 'tva', type: 'string', example: '3.57', description: 'Line VAT, decimal as string'),
    ],
)]
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'clasa' => $this->clasa,
            'grupa' => $this->grupa,
            'art' => $this->art,
            'cant' => $this->cant,
            'preturon' => $this->preturon,
            'cotatva' => $this->cotatva,
            'valoare' => $this->valoare,
            'tva' => $this->tva,
        ];
    }
}
