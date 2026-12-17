<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Support\ReservationAccess;
use App\Support\ReservationTicketPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReservationTicketPdfController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation, ReservationAccess $access, ReservationTicketPdf $pdf): StreamedResponse
    {
        abort_unless($access->allowed($request, $reservation), 404);
        $reservation->load(['schedule', 'tickets', 'payments']);
        abort_unless($reservation->hasDownloadableTickets(), 404);
        $contents = $pdf->render($reservation);

        return response()->streamDownload(function () use ($contents): void {
            echo $contents;
        }, 'E-Ticket-Grand-Senyum-'.$reservation->code.'.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
