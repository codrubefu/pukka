<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Invoice;
use App\Services\InvoicePdf;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class OrderController extends Controller
{
    #[OA\Post(
        path: '/api/v1/orders',
        summary: 'Register the client (or update the existing one), invoice the order and take the products out of stock',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            ref: '#/components/schemas/OrderRequest',
            examples: [
                new OA\Examples(example: 'person', summary: 'Person (pj: false)', value: [
                    'nrcmd' => 'WEB-1001',
                    'payment_method' => 'card',
                    'client' => [
                        'pj' => false, 'den' => 'Popescu', 'prenume' => 'Ana', 'cnpcui' => null, 'email' => 'ana@example.com', 'tel' => '0700000000',
                        'adresa1' => 'Str. Exemplu 1', 'oras' => 'Bucuresti', 'idjudet' => 2, 'cp' => '010101',
                    ],
                    'adrliv' => null,
                    'produse' => [['idprod' => 92964, 'cant' => 2, 'pret' => 18], ['idprod' => 92094, 'cant' => 3, 'pret' => 3]],
                ]),
                new OA\Examples(example: 'company', summary: 'Company (pj: true)', value: [
                    'nrcmd' => 'WEB-1002',
                    'payment_method' => 'payment_on_delivery',
                    'client' => [
                        'pj' => true, 'den' => 'Exemplu SRL', 'cnpcui' => 'RO12345678', 'nrc' => 'J40/1/2020', 'email' => 'office@example.com', 'tel' => '0700000000',
                        'adresa1' => 'Str. Exemplu 1', 'oras' => 'Bucuresti', 'idjudet' => 2, 'cp' => '010101',
                    ],
                    'adrliv' => null,
                    'produse' => [['idprod' => 92964, 'cant' => 2, 'pret' => 18], ['idprod' => 92094, 'cant' => 3, 'pret' => 3]],
                ]),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Invoice created, or in-shop order emailed (nothing is saved; nrfact and nrfactspec are null)', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')])),
            new OA\Response(response: 200, description: 'This order number was already invoiced; nothing was changed', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function store(StoreOrderRequest $request, OrderService $orders): OrderResource|JsonResponse
    {
        if ($request->validated('payment_method') === 'on_shop') {
            return (new OrderResource($orders->notifyInShop($request->validated())))->response()->setStatusCode(Response::HTTP_CREATED);
        }

        // The resource answers 201 for a new invoice and 200 for an existing one.
        return new OrderResource($orders->place($request->validated())->load('items'));
    }

    #[OA\Get(
        path: '/api/v1/orders/{nrfact}',
        summary: 'Get one order placed through this API',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(name: 'nrfact', in: 'path', required: true, description: 'Invoice id returned by POST /orders', schema: new OA\Schema(type: 'integer', example: 11698)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function show(string $order): OrderResource
    {
        return new OrderResource(Invoice::query()->placedOnline()->with('items')->findOrFail($order));
    }

    #[OA\Get(
        path: '/api/v1/orders/{nrcmd}/invoice',
        summary: 'Download the invoice of an order placed through this API, as PDF',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(name: 'nrcmd', in: 'path', required: true, description: 'Order number in the shop, as sent to POST /orders', schema: new OA\Schema(type: 'string', example: 'WEB-1001')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The PDF file', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function invoice(string $order, InvoicePdf $pdf): Response
    {
        $invoice = Invoice::query()->placedOnline()->where('nrcmd', $order)->firstOrFail();

        return response($pdf->render($invoice), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$invoice->nrfactspec}.pdf\"",
        ]);
    }
}
