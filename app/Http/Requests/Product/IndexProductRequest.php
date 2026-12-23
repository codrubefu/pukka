<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class IndexProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The limits match the ERP columns: numeric(18,0) ids, char(30) clasa and char(20) grupa.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idclasa' => ['sometimes', 'integer', 'digits_between:1,18'],
            'idgrupa' => ['sometimes', 'integer', 'digits_between:1,18'],
            'clasa' => ['sometimes', 'string', 'max:30'],
            'grupa' => ['sometimes', 'string', 'max:20'],
            'stoc' => ['sometimes', 'boolean'],
        ];
    }
}
