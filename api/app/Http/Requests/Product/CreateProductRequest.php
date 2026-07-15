<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class CreateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isDraft = $this->input('status') === 'draft';
        $req     = $isDraft ? 'nullable' : 'required';

        return [
            // Seller não pode criar já ativo: ativação só via aprovação do admin
            // (ou paused→active na máquina de estados, para itens já aprovados).
            'status'                 => ['nullable', 'in:draft,pending_review'],
            'title'                  => [$req, 'string', 'max:200'],
            'description'            => [$req, 'string', 'max:5000'],
            'category_id'            => [$req, 'integer', 'exists:categories,id'],
            'brand_id'               => ['nullable', 'integer', 'exists:brands,id'],
            'condition'              => [$req, 'in:new_tag,new,like_new,very_good,good,fair'],
            'price_cents'            => [$req, 'integer', 'min:100'],
            'compare_at_price_cents' => ['nullable', 'integer', 'min:100'],
            'size'                   => [$req, 'string', 'max:50'],
            'color'                  => [$req, 'string', 'max:50'],
            'material'               => ['nullable', 'string', 'max:100'],
            'accepts_offer'          => ['nullable', 'boolean'],
            'measurements'           => ['nullable', 'array'],
            'image_paths'            => ['nullable', 'array'],
            'image_paths.*'          => ['nullable', 'string', 'max:500'],
        ];
    }
}
