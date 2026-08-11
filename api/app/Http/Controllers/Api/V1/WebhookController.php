<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payment\ApprovePayment;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function mercadoPago(Request $request, ApprovePayment $approvePayment): JsonResponse
    {
        $dataId = (string) ($request->input('data.id') ?? $request->input('id') ?? '');

        // Sem assinatura válida o webhook não é confiável: qualquer um poderia
        // POSTar e marcar um pedido como pago (os provider_payment_id de mock
        // são previsíveis). Exige HMAC do MercadoPago.
        if (! $this->signatureIsValid($request, $dataId)) {
            Log::warning('MP Webhook: assinatura inválida ou ausente', ['data_id' => $dataId]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $type = $request->input('type') ?? $request->input('topic');

        if ($type !== 'payment') {
            return response()->json(['ok' => true]);
        }

        $payment = Payment::where('provider_payment_id', $dataId)->first();

        if (! $payment) {
            return response()->json(['ok' => true]);
        }

        $status = match ($request->input('data.status') ?? 'pending') {
            'approved'   => 'paid',
            'rejected',
            'cancelled'  => 'failed',
            'refunded'   => 'refunded',
            default      => 'processing',
        };

        if ($status === 'paid') {
            $approvePayment->execute($payment);
        } else {
            // failed/refunded/processing: limpa paid_at (não está pago).
            $payment->update(['status' => $status, 'paid_at' => null]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Valida a assinatura HMAC do MercadoPago.
     *
     * Header `x-signature: ts=<ts>,v1=<hash>` + header `x-request-id`.
     * Manifesto: "id:<data.id>;request-id:<x-request-id>;ts:<ts>;"
     * assinado com HMAC-SHA256 usando o webhook secret.
     */
    private function signatureIsValid(Request $request, string $dataId): bool
    {
        $secret = (string) config('services.mercadopago.webhook_secret', '');

        // Sem segredo configurado não há como validar → não confiar no webhook.
        if ($secret === '') {
            return false;
        }

        $requestId = (string) $request->header('x-request-id', '');
        $header    = (string) $request->header('x-signature', '');

        if ($requestId === '' || $header === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $piece) {
            [$key, $value] = array_pad(explode('=', trim($piece), 2), 2, '');
            $parts[trim($key)] = trim($value);
        }

        $ts = $parts['ts'] ?? '';
        $v1 = $parts['v1'] ?? '';

        if ($ts === '' || $v1 === '') {
            return false;
        }

        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
        $expected = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expected, $v1);
    }
}
