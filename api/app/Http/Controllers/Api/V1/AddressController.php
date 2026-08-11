<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AddressController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $addresses = Address::where('user_id', auth()->id())->orderByDesc('is_default')->get();
        return AddressResource::collection($addresses);
    }

    public function store(Request $request): JsonResponse
    {
        $raw = $request->validate([
            'label'        => ['nullable', 'string', 'max:50'],
            // Accept both frontend aliases and canonical names
            'recipient'    => ['required_without:name', 'nullable', 'string', 'max:100'],
            'name'         => ['required_without:recipient', 'nullable', 'string', 'max:100'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'zipcode'      => ['required_without:zip_code', 'nullable', 'string', 'max:10'],
            'zip_code'     => ['required_without:zipcode', 'nullable', 'string', 'max:10'],
            'street'       => ['required', 'string', 'max:200'],
            'number'       => ['required', 'string', 'max:20'],
            'complement'   => ['nullable', 'string', 'max:100'],
            'district'     => ['required_without:neighborhood', 'nullable', 'string', 'max:100'],
            'neighborhood' => ['required_without:district', 'nullable', 'string', 'max:100'],
            'city'         => ['required', 'string', 'max:100'],
            'state'        => ['required', 'string', 'size:2'],
            'is_default'   => ['nullable', 'boolean'],
        ]);

        $data = $this->normalize($raw);

        if (!empty($data['is_default'])) {
            Address::where('user_id', auth()->id())->update(['is_default' => false]);
        }

        $address = Address::create(array_merge($data, ['user_id' => auth()->id()]));

        return AddressResource::make($address)->response()->setStatusCode(201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $address = Address::where('user_id', auth()->id())->findOrFail($id);

        $raw = $request->validate([
            'label'        => ['nullable', 'string', 'max:50'],
            'recipient'    => ['nullable', 'string', 'max:100'],
            'name'         => ['nullable', 'string', 'max:100'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'zipcode'      => ['nullable', 'string', 'max:10'],
            'zip_code'     => ['nullable', 'string', 'max:10'],
            'street'       => ['sometimes', 'string', 'max:200'],
            'number'       => ['sometimes', 'string', 'max:20'],
            'complement'   => ['nullable', 'string', 'max:100'],
            'district'     => ['nullable', 'string', 'max:100'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'city'         => ['sometimes', 'string', 'max:100'],
            'state'        => ['sometimes', 'string', 'size:2'],
            'is_default'   => ['nullable', 'boolean'],
        ]);

        $data = $this->normalize($raw);

        if (!empty($data['is_default'])) {
            Address::where('user_id', auth()->id())->update(['is_default' => false]);
        }

        $address->update($data);
        return AddressResource::make($address)->response();
    }

    public function setDefault(int $id): JsonResponse
    {
        Address::where('user_id', auth()->id())->update(['is_default' => false]);
        $address = Address::where('user_id', auth()->id())->findOrFail($id);
        $address->update(['is_default' => true]);
        return AddressResource::make($address)->response();
    }

    public function destroy(int $id): JsonResponse
    {
        Address::where('user_id', auth()->id())->findOrFail($id)->delete();
        return response()->json(['message' => 'Endereço removido.']);
    }

    /** Map frontend field aliases to canonical DB column names. */
    private function normalize(array $data): array
    {
        if (isset($data['recipient']) && !isset($data['name'])) {
            $data['name'] = $data['recipient'];
        }
        if (isset($data['zipcode']) && !isset($data['zip_code'])) {
            $data['zip_code'] = $data['zipcode'];
        }
        if (isset($data['district']) && !isset($data['neighborhood'])) {
            $data['neighborhood'] = $data['district'];
        }
        unset($data['recipient'], $data['zipcode'], $data['district']);
        return $data;
    }
}
