<?php

namespace App\Support;

use App\Models\Reservation;
use Illuminate\Http\Request;

class ReservationAccess
{
    public function allowed(Request $request, Reservation $reservation): bool
    {
        $owner = $request->session()->get('reservation_owner');
        $verifiedUntil = $request->session()->get('verified_reservations.'.$reservation->id, 0);

        return (is_string($owner) && hash_equals($reservation->owner_hash, hash('sha256', $owner)))
            || (is_int($verifiedUntil) && $verifiedUntil > now()->timestamp)
            || $this->ownedByVerifiedAccount($request, $reservation);
    }

    public function ownedByVerifiedAccount(Request $request, Reservation $reservation): bool
    {
        $user = $request->user();

        return $user && ! $user->is_admin && $user->hasVerifiedEmail()
            && hash_equals(mb_strtolower(trim($user->email)), mb_strtolower(trim($reservation->buyer_email)));
    }

    public function grant(Request $request, Reservation $reservation): void
    {
        $request->session()->put('verified_reservations.'.$reservation->id, now()->addHour()->timestamp);
        $request->session()->put('last_reservation_id', $reservation->id);
    }
}
