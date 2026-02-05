<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class GuestLocationController extends Controller
{
    /**
     * Get approximate location from client IP (no user permission needed).
     * Uses ip-api.com free tier - returns lat, lng, city, state, country.
     */
    public function approximate(): JsonResponse
    {
        $ip = request()->ip();
        if (in_array($ip, ['127.0.0.1', '::1', 'localhost'])) {
            return response()->json([
                'success' => true,
                'latitude' => 6.5244,
                'longitude' => 3.3792,
                'city' => 'Lagos',
                'state' => 'Lagos',
                'country' => 'Nigeria',
                'address_line_1' => 'Lagos, Nigeria',
            ]);
        }

        try {
            $response = Http::timeout(5)->get('http://ip-api.com/json/' . $ip, [
                'fields' => 'lat,lon,city,regionName,country,status',
            ]);
            $data = $response->json();

            if (empty($data) || ($data['status'] ?? '') !== 'success') {
                return response()->json([
                    'success' => true,
                    'latitude' => 6.5244,
                    'longitude' => 3.3792,
                    'city' => 'Lagos',
                    'state' => 'Lagos',
                    'country' => 'Nigeria',
                    'address_line_1' => 'Lagos, Nigeria',
                ]);
            }

            $city = $data['city'] ?? 'Lagos';
            $state = $data['regionName'] ?? 'Lagos';
            $country = $data['country'] ?? 'Nigeria';
            $addressLine1 = trim(implode(', ', array_filter([$city, $state, $country])));

            return response()->json([
                'success' => true,
                'latitude' => (float) ($data['lat'] ?? 6.5244),
                'longitude' => (float) ($data['lon'] ?? 3.3792),
                'city' => $city,
                'state' => $state,
                'country' => $country,
                'address_line_1' => $addressLine1 ?: 'Lagos, Nigeria',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => true,
                'latitude' => 6.5244,
                'longitude' => 3.3792,
                'city' => 'Lagos',
                'state' => 'Lagos',
                'country' => 'Nigeria',
                'address_line_1' => 'Lagos, Nigeria',
            ]);
        }
    }
}
