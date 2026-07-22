<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_name'     => ['required', 'string', 'max:100', 'unique:seller_profiles,store_name'],
            'bio'            => ['nullable', 'string', 'max:1000'],
            'document'       => [
                'required', 'string', 'max:18',
                function ($attribute, $value, $fail) {
                    $digits = preg_replace('/\D/', '', $value);
                    if (strlen($digits) < 11) return; // comprimento mínimo validado em outro momento
                    $taken = \App\Models\SellerProfile::whereRaw(
                        "REPLACE(REPLACE(REPLACE(document, '.', ''), '-', ''), '/', '') = ?",
                        [$digits]
                    )->exists();
                    if ($taken) {
                        $fail('Este CPF/CNPJ já está cadastrado em outra loja.');
                    }
                },
            ], // CPF ou CNPJ
            'accepted_terms' => ['required', 'accepted'],         // must be true/1/"true"/"1"/"on"/"yes"
        ];
    }

    public function messages(): array
    {
        return [
            'store_name.required' => 'Informe o nome da loja.',
            'store_name.unique'   => 'Este nome de loja já está em uso. Escolha outro.',
            'document.required'   => 'Informe seu CPF ou CNPJ.',
            'accepted_terms.required' => 'Você precisa aceitar os termos para criar uma loja.',
            'accepted_terms.accepted' => 'Você precisa aceitar os termos para criar uma loja.',
        ];
    }
}
