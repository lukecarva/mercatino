<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\LedgerEntryResource;
use App\Models\LedgerEntry;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LedgerController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $entries = LedgerEntry::where('seller_id', $seller->id)
            ->latest()
            ->paginate(20);

        return LedgerEntryResource::collection($entries);
    }
}
