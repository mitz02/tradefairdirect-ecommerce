<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsVehicleController extends Controller
{
    /**
     * Display a listing of vehicles
     */
    public function index(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicles = $logisticsUser->vehicles()
            ->latest()
            ->get();

        return Inertia::render('logistics/vehicles/Index', [
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Show the form for creating a new vehicle
     */
    public function create(): Response
    {
        return Inertia::render('logistics/vehicles/Create');
    }

    /**
     * Store a newly created vehicle
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'vehicle_type' => 'required|string|in:bike,keke,car,bus,truck,bicycle',
            'plate_number' => 'nullable|string|max:20',
            'make' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'color' => 'nullable|string|max:50',
            'photos' => 'required|array|min:1|max:3',
            'photos.*' => 'file|mimes:jpg,jpeg,png|max:2048',
            'max_weight_kg' => 'nullable|numeric|min:0',
            'load_capacity_description' => 'nullable|string|max:500',
        ]);

        try {
            // Upload photos
            $photoPaths = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        $photoPaths[] = $photo->store('logistics/vehicles/photos', 'public');
                    }
                }
            }

            $vehicle = LogisticsVehicle::create([
                'logistics_user_id' => $logisticsUser->id,
                'vehicle_type' => $validated['vehicle_type'],
                'plate_number' => $validated['plate_number'] ?? null,
                'make' => $validated['make'] ?? null,
                'model' => $validated['model'] ?? null,
                'year' => $validated['year'] ?? null,
                'color' => $validated['color'] ?? null,
                'photos' => $photoPaths,
                'max_weight_kg' => $validated['max_weight_kg'] ?? null,
                'load_capacity_description' => $validated['load_capacity_description'] ?? null,
                'status' => 'pending', // Awaiting admin approval
            ]);

            return redirect()->route('logistics.vehicles.index')
                ->with('success', 'Vehicle added successfully! Awaiting admin approval.');
        } catch (\Exception $e) {
            \Log::error('Vehicle creation error: ' . $e->getMessage());
            return back()->withErrors([
                'error' => 'Failed to add vehicle. Please try again.',
            ])->withInput();
        }
    }

    /**
     * Display the specified vehicle
     */
    public function show($vehicle): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicle = LogisticsVehicle::where('id', $vehicle)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        return Inertia::render('logistics/vehicles/Show', [
            'vehicle' => $vehicle,
        ]);
    }

    /**
     * Show the form for editing the specified vehicle
     */
    public function edit($vehicle): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicle = LogisticsVehicle::where('id', $vehicle)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        return Inertia::render('logistics/vehicles/Edit', [
            'vehicle' => $vehicle,
        ]);
    }

    /**
     * Update the specified vehicle
     */
    public function update(Request $request, $vehicle)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicle = LogisticsVehicle::where('id', $vehicle)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        $validated = $request->validate([
            'vehicle_type' => 'required|string|in:bike,keke,car,bus,truck,bicycle',
            'plate_number' => 'nullable|string|max:20',
            'make' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'color' => 'nullable|string|max:50',
            'photos' => 'nullable|array|max:3',
            'photos.*' => 'file|mimes:jpg,jpeg,png|max:2048',
            'max_weight_kg' => 'nullable|numeric|min:0',
            'load_capacity_description' => 'nullable|string|max:500',
        ]);

        try {
            $updateData = [
                'vehicle_type' => $validated['vehicle_type'],
                'plate_number' => $validated['plate_number'] ?? null,
                'make' => $validated['make'] ?? null,
                'model' => $validated['model'] ?? null,
                'year' => $validated['year'] ?? null,
                'color' => $validated['color'] ?? null,
                'max_weight_kg' => $validated['max_weight_kg'] ?? null,
                'load_capacity_description' => $validated['load_capacity_description'] ?? null,
            ];

            // Handle photos: use existing_photos from form if provided, otherwise keep current photos
            $existingPhotos = $vehicle->photos ?? [];
            
            // If existing_photos is provided in the request, use it (handles both array and JSON string)
            if ($request->has('existing_photos')) {
                $existingPhotosInput = $request->input('existing_photos');
                if (is_array($existingPhotosInput)) {
                    $existingPhotos = $existingPhotosInput;
                } elseif (is_string($existingPhotosInput)) {
                    $decoded = json_decode($existingPhotosInput, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $existingPhotos = $decoded;
                    }
                }
            }
            
            // Upload new photos if provided
            if ($request->hasFile('photos')) {
                $photoPaths = [];
                $photos = $request->file('photos');
                // Handle both single file and array of files
                if (!is_array($photos)) {
                    $photos = [$photos];
                }
                foreach ($photos as $photo) {
                    if ($photo && $photo->isValid()) {
                        $photoPaths[] = $photo->store('logistics/vehicles/photos', 'public');
                    }
                }
                // Merge existing photos (after potential removal) with new photos
                $updateData['photos'] = array_merge($existingPhotos, $photoPaths);
            } else {
                // If no new photos, just update with existing photos (which may have been modified)
                $updateData['photos'] = $existingPhotos;
            }

            $vehicle->update($updateData);

            return redirect()->route('logistics.vehicles.index')
                ->with('success', 'Vehicle updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Vehicle update error: ' . $e->getMessage());
            return back()->withErrors([
                'error' => 'Failed to update vehicle. Please try again.',
            ])->withInput();
        }
    }

    /**
     * Remove the specified vehicle
     */
    public function destroy($vehicle)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicle = LogisticsVehicle::where('id', $vehicle)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        // Delete photos
        if ($vehicle->photos) {
            foreach ($vehicle->photos as $photo) {
                Storage::disk('public')->delete($photo);
            }
        }

        $vehicle->delete();

        return redirect()->route('logistics.vehicles.index')
            ->with('success', 'Vehicle removed successfully.');
    }

    /**
     * Request approval for vehicle
     */
    public function requestApproval($vehicle)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $vehicle = LogisticsVehicle::where('id', $vehicle)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        if ($vehicle->status === 'approved') {
            return back()->with('info', 'Vehicle is already approved.');
        }

        $vehicle->update([
            'status' => 'pending',
        ]);

        return back()->with('success', 'Approval request submitted. Please wait for admin review.');
    }
}
