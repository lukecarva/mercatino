<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\TopbarMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TopbarMessageController extends Controller
{
    public function index(): JsonResponse
    {
        $data = Cache::remember('topbar_messages', 600, function () {
            return TopbarMessage::where('is_active', true)
                ->orderBy('position')
                ->pluck('text')
                ->all();
        });

        return response()->json($data);
    }
}
