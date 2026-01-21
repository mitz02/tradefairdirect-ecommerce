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
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'postal_code' => 'required|string|max:20',
            'country' => 'nullable|string|max:100',
            'is_default' => 'boolean',
        ]);

        $validated['buyer_id'] = $buyer->id;

        // If this is set as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            $buyer->buyerAddresses()->update(['is_default' => false]);
        }

        BuyerAddress::create($validated);

        return back()->with('success', 'Address added successfully.');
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
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'postal_code' => 'required|string|max:20',
            'country' => 'nullable|string|max:100',
            'is_default' => 'boolean',
        ]);

        // If this is set as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            $buyer->buyerAddresses()->where('id', '!=', $buyerAddress->id)->update(['is_default' => false]);
        }

        $buyerAddress->update($validated);

        return back()->with('success', 'Address updated successfully.');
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
