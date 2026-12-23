<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'LoginRequest',
    required: ['name', 'password'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Ana Popescu'),
        new OA\Property(property: 'password', type: 'string', format: 'password', example: 'parola-sigura-2026'),
        new OA\Property(property: 'device_name', type: 'string', maxLength: 100, example: 'swagger', description: 'Label for the issued token'),
    ],
)]
class LoginRequest extends FormRequest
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
            'password' => ['required', 'string', 'max:128'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
