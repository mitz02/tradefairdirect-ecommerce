<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SponsoredProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SponsoredProductTrackingController extends Controller
{
    /**
     * Redirect to product page and increment click count for the sponsored campaign.
     * GET /go/sponsored/{id}
     */
    public function redirect(SponsoredProduct $sponsoredProduct): RedirectResponse
    {
        $product = $sponsoredProduct->product;
        if (!$product) {
            return redirect()->route('products.index');
        }
        $sponsoredProduct->incrementClicks();
        return redirect()->route('product.show', ['slug' => $product->slug]);
    }

    /**
     * Record an impression when a sponsored product is shown (e.g. in viewport).
     * Throttled per session to avoid inflating: same sponsored_id at most once per 5 minutes per session.
     * GET /sponsored-products/{id}/impression
     */
    public function impression(Request $request, SponsoredProduct $sponsoredProduct): Response
    {
        $key = 'sponsored_impression_' . $sponsoredProduct->id;
        $expiry = $request->session()->get($key . '_expiry');
        if ($expiry && now()->timestamp > $expiry) {
            $request->session()->forget([$key, $key . '_expiry']);
        }
        if (!$request->session()->has($key)) {
            $sponsoredProduct->incrementImpressions();
            $request->session()->put($key, now()->timestamp);
            $request->session()->put($key . '_expiry', now()->addMinutes(5)->timestamp);
        }
        return response('', 204);
    }
}
