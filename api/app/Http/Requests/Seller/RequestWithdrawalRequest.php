<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class RequestWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount_cents' => ['required', 'integer', 'min:1'],
            'pix_key'      => ['required', 'string', 'max:150'],
            'pix_key_type' => ['required', 'in:cpf,cnpj,email,phone,random'],
        ];
    }
}
