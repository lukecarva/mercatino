<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class ListProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q'          => ['nullable', 'string', 'max:200'],
            'category'   => ['nullable', 'string', 'exists:categories,slug'],
            'brand'      => ['nullable', 'string', 'exists:brands,slug'],
            'condition'  => ['nullable', 'in:new,like_new,good,fair'],
            'size'       => ['nullable', 'string', 'max:50'],
            'color'      => ['nullable', 'string', 'max:50'],
            'price_min'  => ['nullable', 'integer', 'min:0'],
            'price_max'  => ['nullable', 'integer', 'min:0'],
            'sort'       => ['nullable', 'in:newest,price_asc,price_desc'],
            'featured'   => ['nullable', 'boolean'],
            'page'       => ['nullable', 'integer', 'min:1'],
        ];
    }
}
