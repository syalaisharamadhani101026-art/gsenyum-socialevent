<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Support\ReservationAccess;
use App\Support\ReservationRecoveryAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReservationRecoveryController extends Controller
{
    public function create(): Response
    {
        return $this->page('customer.reservations.forgot');
    }

    public function store(Request $request, ReservationRecoveryAccess $recovery): Response
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']],
            ['email.required' => 'Email pembeli wajib diisi.', 'email.email' => 'Masukkan alamat email yang valid.']);
        try {
            $recovery->request($data['email']);
        } catch (Throwable) {
            Log::warning('Reservation recovery request unavailable.');
        }

        return $this->page('customer.reservations.forgot', ['submitted' => true]);
    }

    public function show(#[\SensitiveParameter] string $token, ReservationRecoveryAccess $recovery): Response
    {
        $valid = $recovery->valid($token);

        return $this->page('customer.reservations.recover', compact('token', 'valid'), $valid ? 200 : 410);
    }

    public function consume(Request $request, ReservationRecoveryAccess $recovery, ReservationAccess $access): Response|RedirectResponse
    {
        $token = $request->input('token');
        $ids = is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? $recovery->consume($token) : null;
        if ($ids === null) {
            return $this->page('customer.reservations.recover', ['valid' => false], 410);
        }
        foreach (Reservation::whereIn('id', $ids)->get() as $reservation) {
            $access->grant($request, $reservation);
        }
        $request->session()->put('recovered_reservations', $ids);

        return $this->redirect(count($ids) === 1 ? 'reservations.result' : 'reservations.recovery.choices');
    }

    public function choices(Request $request): Response|RedirectResponse
    {
        $ids = $this->permittedIds($request);
        if ($ids === []) {
            return $this->redirect('reservations.recovery.create');
        }
        $reservations = Reservation::with('schedule')->whereIn('id', $ids)->orderByDesc('id')->paginate(15);

        return $this->page('customer.reservations.recovered', compact('reservations'));
    }

    public function select(Request $request): RedirectResponse
    {
        $data = $request->validate(['reservation_id' => ['required', 'integer']]);
        abort_unless(in_array((int) $data['reservation_id'], $this->permittedIds($request), true), 404);
        $request->session()->put('last_reservation_id', (int) $data['reservation_id']);

        return $this->redirect('reservations.result');
    }

    private function permittedIds(Request $request): array
    {
        return array_values(array_filter((array) $request->session()->get('recovered_reservations', []),
            fn ($id): bool => is_int($id) && (int) $request->session()->get('verified_reservations.'.$id, 0) > now()->timestamp));
    }

    private function page(string $view, array $data = [], int $status = 200): Response
    {
        return response()->view($view, $data, $status)->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function redirect(string $route): RedirectResponse
    {
        return to_route($route)->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
