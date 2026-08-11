<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Order\CreateOrder;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __invoke(Request $request, CreateOrder $action): JsonResponse
    {
        $data = $request->validate([
            // Endereço: id de um endereço salvo OU objeto inline (criado no pedido).
            'address_id'                    => ['required_without:address', 'nullable', 'integer'],
            'address'                       => ['required_without:address_id', 'nullable', 'array'],
            'address.name'                  => ['required_with:address', 'string', 'max:100'],
            'address.phone'                 => ['nullable', 'string', 'max:20'],
            'address.zip_code'              => ['required_with:address', 'string', 'max:10'],
            'address.street'                => ['required_with:address', 'string', 'max:200'],
            'address.number'                => ['required_with:address', 'string', 'max:20'],
            'address.complement'            => ['nullable', 'string', 'max:100'],
            'address.neighborhood'          => ['required_with:address', 'string', 'max:100'],
            'address.city'                  => ['required_with:address', 'string', 'max:100'],
            'address.state'                 => ['required_with:address', 'string', 'size:2'],

            'payment_method'                => ['required', 'in:pix,credit_card,boleto'],
            'card_token'                    => ['required_if:payment_method,credit_card', 'nullable', 'string'],
            'coupon_code'                   => ['nullable', 'string', 'max:30'],

            // Frete: o cliente escolhe a OPÇÃO (id); o preço é resolvido no
            // servidor (ShippingService). Nunca aceitamos o valor do frete do cliente.
            'shipping'                      => ['nullable', 'array'],
            'shipping.*.seller_id'          => ['required', 'integer'],
            'shipping.*.shipping_option_id' => ['required', 'string'],
        ]);

        $order = $action->execute(auth()->user(), $data);

        return OrderResource::make($order)
            ->response()
            ->setStatusCode(201);
    }
}
