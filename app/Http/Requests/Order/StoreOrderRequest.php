<?php

namespace App\Http\Requests\Order;

use App\Models\County;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OrderRequest',
    required: ['nrcmd', 'payment_method', 'client', 'produse'],
    properties: [
        new OA\Property(property: 'nrcmd', type: 'string', maxLength: 50, example: 'WEB-1001', description: 'Order number in the shop. Sending it again returns the first invoice.'),
        new OA\Property(property: 'payment_method', type: 'string', enum: ['card', 'payment_on_delivery', 'on_shop'], example: 'card', description: 'Not saved in the ERP. With on_shop nothing is written to the ERP and there is no invoice; only the emails are sent.'),
        new OA\Property(
            property: 'client',
            required: ['pj', 'den', 'adresa1', 'oras', 'idjudet'],
            properties: [
                new OA\Property(property: 'pj', type: 'boolean', example: false, description: 'true = company, found by cnpcui; false = person, found by email. An existing client is updated with the details given here; those left out or empty stay as they are in the ERP.'),
                new OA\Property(property: 'den', type: 'string', maxLength: 100, example: 'Popescu', description: 'Company name or last name'),
                new OA\Property(property: 'prenume', type: 'string', maxLength: 60, example: 'Ana', description: 'Required for a person', nullable: true),
                new OA\Property(property: 'cnpcui', type: 'string', maxLength: 20, example: 'RO12345678', description: 'Company (pj: true): tax number, required, with or without RO. Person (pj: false): CNP of exactly 13 digits, or null', nullable: true),
                new OA\Property(property: 'nrc', type: 'string', maxLength: 50, description: 'Trade register number', nullable: true),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 100, example: 'ana@example.com', description: 'Required for a person', nullable: true),
                new OA\Property(property: 'tel', type: 'string', maxLength: 20, example: '0700000000', nullable: true),
                new OA\Property(property: 'adresa1', type: 'string', maxLength: 100, example: 'Str. Exemplu 1'),
                new OA\Property(property: 'oras', type: 'string', maxLength: 40, example: 'Bucuresti'),
                new OA\Property(property: 'idjudet', type: 'integer', example: 2, description: 'County id (dbo.judet)'),
                new OA\Property(property: 'cp', type: 'string', maxLength: 10, example: '010101', description: 'Postal code, at most 10 characters', nullable: true),
            ],
            type: 'object',
        ),
        new OA\Property(property: 'adrliv', type: 'string', maxLength: 100, description: 'Delivery address', nullable: true),
        new OA\Property(
            property: 'produse',
            type: 'array',
            maxItems: 100,
            minItems: 1,
            items: new OA\Items(required: ['idprod', 'cant', 'pret'], properties: [
                new OA\Property(property: 'idprod', type: 'integer', example: 92964),
                new OA\Property(property: 'cant', type: 'number', example: 2, description: 'At most 3 decimals'),
                new OA\Property(property: 'pret', type: 'number', example: 18, description: 'Final unit price in RON, VAT included, at most 2 decimals'),
            ], type: 'object'),
            example: [
                ['idprod' => 92964, 'cant' => 2, 'pret' => 18],
                ['idprod' => 92094, 'cant' => 3, 'pret' => 3],
            ],
        ),
    ],
)]
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The lengths match the ERP columns.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isCompany = $this->boolean('client.pj');

        return [
            'nrcmd' => ['required', 'string', 'max:50'],
            'payment_method' => ['required', 'string', Rule::in(['card', 'payment_on_delivery', 'on_shop'])],
            'adrliv' => ['nullable', 'string', 'max:100'],

            'client' => ['required', 'array'],
            'client.pj' => ['required', 'boolean'],
            'client.den' => ['required', 'string', 'max:100'],
            'client.prenume' => [Rule::requiredIf(! $isCompany), 'nullable', 'string', 'max:60'],
            'client.cnpcui' => $isCompany
                ? ['required', 'string', 'max:20', 'regex:/^[a-z ]*\d[a-z\d ]*$/i']
                : ['nullable', 'string', 'digits:13'],
            'client.nrc' => ['nullable', 'string', 'max:50'],
            'client.email' => [Rule::requiredIf(! $isCompany), 'nullable', 'string', 'email', 'max:100'],
            'client.tel' => ['nullable', 'string', 'max:20'],
            'client.adresa1' => ['required', 'string', 'max:100'],
            'client.oras' => ['required', 'string', 'max:40'],
            'client.idjudet' => ['bail', 'required', 'integer', 'digits_between:1,18', Rule::exists(County::class, 'idjudet')],
            'client.cp' => ['nullable', 'string', 'max:10'],

            'produse' => ['required', 'array', 'list', 'max:100'],
            'produse.*.idprod' => ['required', 'integer', 'digits_between:1,18'],
            'produse.*.cant' => ['bail', 'required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:9999.999'],
            'produse.*.pret' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999.99'],
        ];
    }
}
