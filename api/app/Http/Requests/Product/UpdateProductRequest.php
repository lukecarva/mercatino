<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Sem 'active': o update genérico não ativa (evita pular a moderação).
            // Ativação passa pelo admin ou pela máquina de estados (paused→active).
            'status'                 => ['sometimes', 'in:draft,pending_review,paused'],
            'title'                  => ['sometimes', 'string', 'max:200'],
            'description'            => ['sometimes', 'string', 'max:5000'],
            'category_id'            => ['sometimes', 'integer', 'exists:categories,id'],
            'brand_id'               => ['nullable', 'integer', 'exists:brands,id'],
            'condition'              => ['sometimes', 'in:new_tag,new,like_new,very_good,good,fair'],
            'price_cents'            => ['sometimes', 'integer', 'min:100'],
            'compare_at_price_cents' => ['nullable', 'integer', 'min:100'],
            'size'                   => ['nullable', 'string', 'max:50'],
            'color'                  => ['nullable', 'string', 'max:50'],
            'material'               => ['nullable', 'string', 'max:100'],
            'accepts_offer'          => ['nullable', 'boolean'],
            'measurements'           => ['nullable', 'array'],
            'image_paths'            => ['nullable', 'array'],
            'image_paths.*'          => ['nullable', 'string', 'max:500'],
        ];
    }
}
