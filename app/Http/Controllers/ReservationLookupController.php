<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Support\ReservationAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReservationLookupController extends Controller
{
    public function create(): Response
    {
        return response(view('customer.reservations.lookup'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, ReservationAccess $access): Response
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], ['required' => ':attribute wajib diisi.', 'email' => 'Masukkan alamat email yang valid.',
            'max' => ':attribute terlalu panjang.', 'string' => ':attribute harus berupa teks.'],
            ['code' => 'Kode reservasi atau kode tiket', 'email' => 'Email pembeli']);
        $code = mb_strtoupper(trim($data['code']));
        $email = mb_strtolower(trim($data['email']));
        $reservation = Reservation::with(['schedule', 'tickets'])
            ->where('code', $code)->where('buyer_email', $email)->first();
        if (! $reservation) {
            $ticket = ReservationTicket::with('reservation.schedule')->where('code', $code)
                ->whereHas('reservation', fn ($query) => $query->where('buyer_email', $email))->first();
            if ($ticket) {
                return response(view('customer.reservations.ticket', compact('ticket')))
                    ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            return response(view('customer.reservations.lookup', [
                'lookupError' => 'Data reservasi tidak ditemukan. Periksa kode dan email Anda.', 'input' => $data,
            ]), 422)->header('Cache-Control', 'private, no-store');
        }

        $access->grant($request, $reservation);
        $reservation->load('payments');

        return response(view('customer.reservations.result', compact('reservation')))->header('Cache-Control', 'private, no-store');
    }
}
