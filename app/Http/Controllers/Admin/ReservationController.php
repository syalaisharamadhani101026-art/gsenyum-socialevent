<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $filters = $this->filters($request);
        $id = filter_var($request->input('schedule_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $schedule = $id !== false ? EventSchedule::find($id) : null;

        return $schedule
            ? to_route('admin.schedules.show', ['schedule' => $schedule->id, ...$filters])->withFragment('reservasi-acara')
            : to_route('admin.schedules.index');
    }

    public function show(Request $request, Reservation $reservation): View
    {
        $filters = $this->filters($request);

        return view('admin.reservations.show', [
            'groups' => AdminNavigation::groups(), 'module' => 'jadwal-acara',
            'reservation' => $reservation->load(['schedule', 'tickets', 'latestPayment']),
            'returnUrl' => route('admin.schedules.show', ['schedule' => $reservation->event_schedule_id, ...$filters]).'#reservasi-acara',
        ]);
    }

    private function filters(Request $request): array
    {
        return array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'expired', 'confirmed', 'review'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]), fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
