<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoService
{
    private string $accessToken;
    private string $baseUrl = 'https://api.mercadopago.com';

    public function __construct()
    {
        // Cast para string: a chave de config existe como null quando a env não
        // está definida (o default de config() não cobre null), o que quebraria
        // a propriedade tipada. Sem token => modo mock (ver isFakeMode()).
        $this->accessToken = (string) config('services.mercadopago.access_token');
    }

    /**
     * Modo mock: sem credencial do gateway ou em ambiente local.
     * Nesse modo os pagamentos são simulados (ver endpoint de simulação).
     */
    public static function isFakeMode(): bool
    {
        return ! config('services.mercadopago.access_token') || app()->isLocal();
    }

    public function createPixPayment(Order $order): array
    {
        if (self::isFakeMode()) {
            return $this->fakePixPayment($order);
        }

        $response = Http::withToken($this->accessToken)
            ->post("{$this->baseUrl}/v1/payments", [
                'transaction_amount' => $order->total_cents / 100,
                'description'        => "Pedido {$order->code}",
                'payment_method_id'  => 'pix',
                'payer'              => [
                    'email' => $order->buyer->email,
                ],
                'external_reference' => $order->code,
                'notification_url'   => url('/api/v1/webhooks/mercadopago'),
            ]);

        if ($response->failed()) {
            Log::error('MP PIX error', ['response' => $response->json()]);
            throw new \RuntimeException('Erro ao gerar pagamento PIX.');
        }

        $data = $response->json();

        return [
            'provider_payment_id' => (string) $data['id'],
            'pix_qr_code'         => $data['point_of_interaction']['transaction_data']['qr_code'],
            'pix_qr_base64'       => $data['point_of_interaction']['transaction_data']['qr_code_base64'],
            'pix_expiration'      => now()->addMinutes(30),
            'provider_data'       => $data,
        ];
    }

    public function createCardPayment(Order $order, string $token, int $installments = 1): array
    {
        if (self::isFakeMode()) {
            return ['provider_payment_id' => 'fake-card-' . $order->code, 'status' => 'paid'];
        }

        $response = Http::withToken($this->accessToken)
            ->post("{$this->baseUrl}/v1/payments", [
                'transaction_amount' => $order->total_cents / 100,
                'token'              => $token,
                'description'        => "Pedido {$order->code}",
                'installments'       => $installments,
                'payer'              => ['email' => $order->buyer->email],
                'external_reference' => $order->code,
                'notification_url'   => url('/api/v1/webhooks/mercadopago'),
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Erro ao processar cartão.');
        }

        return $response->json();
    }

    public function getPaymentStatus(string $providerPaymentId): string
    {
        if (self::isFakeMode()) {
            return 'pending';
        }

        $response = Http::withToken($this->accessToken)
            ->get("{$this->baseUrl}/v1/payments/{$providerPaymentId}");

        return $response->json('status', 'pending');
    }

    private function fakePixPayment(Order $order): array
    {
        return [
            'provider_payment_id' => 'fake-pix-' . $order->code,
            'pix_qr_code'         => '00020126580014br.gov.bcb.pix0136fake-key-' . $order->code . '5204000053039865802BR5913MARKETPLACE6009SAO PAULO62070503***6304FAKE',
            'pix_qr_base64'       => null,
            'pix_expiration'      => now()->addMinutes(30),
            'provider_data'       => ['fake' => true],
        ];
    }
}
