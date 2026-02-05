<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Dompdf\Dompdf;
use Dompdf\Options;

class OrderReceiptController extends Controller
{
    /**
     * Download order receipt as PDF
     */
    public function download($orderId)
    {
        $vendor = auth()->user()->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $order = BuyerOrder::with(['vendor.user', 'items.product', 'items.variation', 'buyer'])
            ->where('id', $orderId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        if ($order->payment_status !== 'paid') {
            return back()->withErrors(['receipt' => 'Receipt is only available for paid orders.']);
        }

        return $this->streamPdf($order);
    }

    protected function streamPdf(BuyerOrder $order)
    {
        $logoBase64 = $this->getLogoBase64();
        $html = view('receipts.order', ['order' => $order, 'logoBase64' => $logoBase64])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'receipt-' . preg_replace('/[^a-zA-Z0-9\-_\.]/', '-', $order->order_number) . '.pdf';

        return response()->streamDownload(
            function () use ($dompdf) {
                echo $dompdf->output();
            },
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    protected function getLogoBase64(): ?string
    {
        $path = public_path('images/logo2.png');
        if (!file_exists($path)) {
            return null;
        }
        $data = file_get_contents($path);
        return $data ? base64_encode($data) : null;
    }
}
