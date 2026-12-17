<?php

namespace App\Support;

use App\Models\Reservation;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

class ReservationTicketPdf
{
    public function render(Reservation $reservation): string
    {
        $cache = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($cache);
        $options = new Options([
            'defaultFont' => 'DejaVu Sans', 'fontCache' => $cache, 'tempDir' => $cache,
            'chroot' => [public_path('images/brand'), base_path('vendor/dompdf/dompdf/lib/fonts')],
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'allowedProtocols' => ['file://', 'data://'], 'logOutputFile' => null,
        ]);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'portrait');
        $pdf->loadHtml(view('customer.reservations.pdf', [
            'reservation' => $reservation, 'sandbox' => $reservation->verifiedTicketPayment()?->environment === 'sandbox',
            'logo' => 'data:image/jpeg;base64,'.base64_encode(File::get(public_path('images/brand/logo-grand-senyum-print.jpg'))),
        ])->render(), 'UTF-8');
        $pdf->render();
        $pdf->getCanvas()->page_text(451, 809, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.4, 0.36, 0.3]);

        return $pdf->output();
    }
}
