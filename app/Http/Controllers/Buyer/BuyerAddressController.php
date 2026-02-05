<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerAddress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerAddressController extends Controller
{
    /**
     * Display a listing of buyer addresses
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        $addresses = $buyer->buyerAddresses()->latest()->get();

        return Inertia::render('buyer/addresses/Index', [
            'addresses' => $addresses,
        ]);
    }

    /**
     * Show the form for creating a new address
     */
    public function create(Request $request): Response
    {
        return Inertia::render('buyer/addresses/Create', [
            'returnTo' => $request->query('return_to'),
        ]);
    }

    /**
     * Show the form for editing an address
     */
    public function edit($address): Response
    {
        $buyer = auth()->user();
        $buyerAddress = BuyerAddress::findOrFail($address);

        if ($buyerAddress->buyer_id !== $buyer->id) {
            abort(403);
        }

        return Inertia::render('buyer/addresses/Edit', [
            'address' => $buyerAddress,
        ]);
    }

    /**
     * Store a newly created address
     */
    public function store(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'label' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'closest_bus_stop' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'town' => 'nullable|string|max:100',
            'state' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_default' => 'boolean',
        ]);

        $validated['buyer_id'] = $buyer->id;
        $validated['country'] = $validated['country'] ?? 'Nigeria';

        // If this is set as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            $buyer->buyerAddresses()->update(['is_default' => false]);
        }

        $address = BuyerAddress::create($validated);

        $returnTo = $request->input('return_to');
        if ($returnTo === 'checkout') {
            return redirect()->route('buyer.cart.index')
                ->with('success', 'Address added successfully.')
                ->with('selected_address_id', $address->id);
        }

        return redirect()->route('buyer.addresses.index')->with('success', 'Address added successfully.');
    }

    /**
     * Update the specified address
     */
    public function update(Request $request, $address)
    {
        $buyer = auth()->user();
        $buyerAddress = BuyerAddress::findOrFail($address);

        if ($buyerAddress->buyer_id !== $buyer->id) {
            abort(403);
        }

        $validated = $request->validate([
            'label' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'closest_bus_stop' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'town' => 'nullable|string|max:100',
            'state' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_default' => 'boolean',
        ]);

        $validated['country'] = $validated['country'] ?? 'Nigeria';

        // If this is set as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            $buyer->buyerAddresses()->where('id', '!=', $buyerAddress->id)->update(['is_default' => false]);
        }

        $buyerAddress->update($validated);

        return redirect()->route('buyer.addresses.index')->with('success', 'Address updated successfully.');
    }

    /**
     * Remove the specified address
     */
    public function destroy($address)
    {
        $buyer = auth()->user();
        $buyerAddress = BuyerAddress::findOrFail($address);

        if ($buyerAddress->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerAddress->delete();

        return back()->with('success', 'Address deleted successfully.');
    }
}
