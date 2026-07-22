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
            'label' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'full_address' => ['required', 'string', 'max:255'],
            'floor_apartment' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'is_default' => ['boolean'],
        ]);

        $user = $request->user();

        // The first address a user saves has nothing to be "default" relative
        // to, so it may as well be one — avoids an address book that silently
        // has no default until the user thinks to set one.
        if (! empty($data['is_default']) || $user->addresses()->doesntExist()) {
            $user->addresses()->update(['is_default' => false]);
            $data['is_default'] = true;
        }

        $address = $user->addresses()->create($data);

        return response()->json($address, 201);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:255'],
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

        $user = $request->user();
        $wasDefault = $address->is_default;
        $address->delete();

        // Leaving no default behind would silently break checkout prefill.
        if ($wasDefault) {
            $user->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return response()->json(['message' => 'Address deleted.']);
    }
}
