<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->addresses()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'neighborhood' => ['required', 'string', 'max:255'],
            'full_address' => ['required', 'string', 'max:255'],
            'floor_apartment' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'is_default' => ['boolean'],
        ]);

        $user = $request->user();

        if (! empty($data['is_default'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($data);

        return response()->json($address, 201);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'neighborhood' => ['sometimes', 'string', 'max:255'],
            'full_address' => ['sometimes', 'string', 'max:255'],
            'floor_apartment' => ['nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:50'],
            'is_default' => ['boolean'],
        ]);

        if (! empty($data['is_default'])) {
            $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
        }

        $address->update($data);

        return response()->json($address);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }
}
