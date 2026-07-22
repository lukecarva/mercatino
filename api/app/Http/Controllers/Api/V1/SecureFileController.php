<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\DisputeEvidence;
use App\Models\ProductAuthenticityProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serve arquivos sensíveis (provas de autenticidade e evidências de disputa)
 * guardados no disco privado. O acesso é concedido por URL assinada temporária,
 * gerada apenas dentro de respostas já autorizadas (ver *Resource / controllers).
 * As rotas usam o middleware `signed`, então um link adulterado ou expirado é
 * rejeitado antes de chegar aqui.
 */
class SecureFileController extends Controller
{
    public function disputeEvidence(Request $request, DisputeEvidence $evidence): StreamedResponse
    {
        return $this->stream($evidence->path);
    }

    public function productProof(Request $request, ProductAuthenticityProof $proof): StreamedResponse
    {
        return $this->stream($proof->path);
    }

    private function stream(?string $path): StreamedResponse
    {
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        // Inline (ex.: <img src> com a URL assinada), a partir do disco privado.
        return Storage::disk('local')->response($path);
    }
}
