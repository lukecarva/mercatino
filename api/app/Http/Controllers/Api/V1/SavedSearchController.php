<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\SavedSearchResource;
use App\Models\SavedSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SavedSearchController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $searches = SavedSearch::where('user_id', auth()->id())->latest()->get();

        return SavedSearchResource::collection($searches);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'   => ['required', 'string', 'max:100'],
            'params' => ['required', 'array'],
        ]);

        $search = SavedSearch::create([
            'user_id' => auth()->id(),
            'name'    => $request->name,
            'params'  => $request->params,
        ]);

        return SavedSearchResource::make($search)
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(int $id): JsonResponse
    {
        SavedSearch::where('user_id', auth()->id())->findOrFail($id)->delete();

        return response()->json(['message' => 'Busca removida.']);
    }
}
