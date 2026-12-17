<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BanquetInquiry;
use App\Models\Reservation;
use App\Support\ReservationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        abort_unless($user && ! $user->is_admin && $user->hasVerifiedEmail(), 403);
        $email = mb_strtolower(trim($user->email));

        $reservations = Reservation::with(['schedule', 'tickets', 'latestPayment'])
            ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$email])
            ->latest('id')
            ->get();

        $inquiries = BanquetInquiry::whereRaw('LOWER(TRIM(contact_email)) = ?', [$email])
            ->latest('id')
            ->get();

        $stats = [
            'total_reservations' => $reservations->count(),
            'confirmed_tickets' => $reservations->where('status', 'confirmed')->sum('quantity'),
            'pending_payment' => $reservations->where('status', Reservation::PENDING)->count(),
            'total_inquiries' => $inquiries->count(),
        ];

        return response(view('customer.dashboard', compact('user', 'reservations', 'inquiries', 'stats')))
            ->header('Cache-Control', 'private, no-store');
    }

    public function showReservation(Request $request, Reservation $reservation, ReservationAccess $access): RedirectResponse
    {
        abort_unless($access->ownedByVerifiedAccount($request, $reservation), 404);

        $request->session()->put('last_reservation_id', $reservation->id);

        return to_route('reservations.result')->header('Cache-Control', 'private, no-store');
    }

    public function showInquiry(BanquetInquiry $inquiry): Response
    {
        $user = Auth::user();
        abort_unless($user && ! $user->is_admin && $user->hasVerifiedEmail()
            && mb_strtolower(trim($inquiry->contact_email)) === mb_strtolower(trim($user->email)), 404);

        return response(view('customer.packages.inquiry-show', [
            'inquiry' => $inquiry->load(['actions' => fn ($query) => $query->whereNotNull('customer_message')]),
        ]))->header('Cache-Control', 'private, no-store');
    }
}
