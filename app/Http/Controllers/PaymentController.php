<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentProblem;
use App\Models\Reservation;
use App\Support\MidtransGateway;
use App\Support\Payments;
use App\Support\ReservationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentController extends Controller
{
    public function store(Request $request, Reservation $reservation, ReservationAccess $access, Payments $payments): RedirectResponse
    {
        abort_unless($access->allowed($request, $reservation), 404);
        $request->session()->put('last_reservation_id', $reservation->id);
        try {
            $payments->checkout($reservation);

            return to_route('payments.show', $reservation);
        } catch (PaymentProblem $exception) {
            return to_route('reservations.result')->with('payment_message', $exception->getMessage());
        }
    }

    public function show(Request $request, Reservation $reservation, ReservationAccess $access, MidtransGateway $gateway): Response|RedirectResponse
    {
        abort_unless($access->allowed($request, $reservation), 404);
        $request->session()->put('last_reservation_id', $reservation->id);
        $attempt = $reservation->payments()->latest('id')->first();
        if (! $attempt || ! $attempt->snap_token || $attempt->paid_at || $attempt->closed_at || $attempt->page_expires_at->isPast()) {
            return to_route('reservations.result')->with('payment_message', 'Periksa status pembayaran melalui backend sebelum melanjutkan.');
        }
        try {
            $clientKey = $gateway->clientKey();
        } catch (PaymentProblem $exception) {
            return to_route('reservations.result')->with('payment_message', $exception->getMessage());
        }

        return response(view('customer.payments.checkout', compact('reservation', 'attempt', 'clientKey')))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function check(Request $request, Reservation $reservation, ReservationAccess $access, Payments $payments): RedirectResponse
    {
        abort_unless($access->allowed($request, $reservation), 404);
        $request->session()->put('last_reservation_id', $reservation->id);
        $attempt = $reservation->payments()->latest('id')->first();
        $message = 'Belum ada percobaan pembayaran.';
        if ($attempt) {
            try {
                $verified = $payments->reconcile($attempt);
                $message = 'Hasil pemeriksaan backend: '.$verified->statusLabel().'.';
            } catch (PaymentProblem $exception) {
                $message = $exception->getMessage();
            }
        }

        return to_route('reservations.result')->with('payment_message', $message);
    }
}
