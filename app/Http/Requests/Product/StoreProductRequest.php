<?php

namespace App\Http\Requests\Product;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StoreProductRequest',
    required: ['name', 'sku', 'price'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Laptop Pro 14'),
        new OA\Property(property: 'sku', type: 'string', maxLength: 64, example: 'LAP-0014', description: 'Letters, numbers, dashes, underscores'),
        new OA\Property(property: 'description', type: 'string', maxLength: 5000, nullable: true),
        new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 4999.9),
        new OA\Property(property: 'stock', type: 'integer', minimum: 0, example: 12),
    ],
)]
class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:64', 'alpha_dash:ascii', Rule::unique(Product::class, 'sku')],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
