<?php

namespace App\Http\Controllers;

use App\Exceptions\ReservationPriceChanged;
use App\Http\Requests\ReservationRequest;
use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Support\EventCatalog;
use App\Support\ReservationAccess;
use App\Support\ReserveSeats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function create(Request $request, string $slug): Response
    {
        $request->validate(['quantity' => ['nullable', 'integer', 'min:0', 'max:'.config('reservations.max_tickets')], 'form' => ['nullable', 'uuid']]);
        $schedule = EventSchedule::visibleToCustomer()->withAvailability()->where('slug', $slug)->firstOrFail();
        $oldToken = old('form_token');
        $token = $request->filled('form') ? $request->string('form')->toString()
            : (is_string($oldToken) && Str::isUuid($oldToken) && $request->session()->has('reservation_forms.'.$oldToken) ? $oldToken : (string) Str::uuid());
        $draft = $request->session()->get('reservation_forms.'.$token);
        if ($draft && $draft['schedule_id'] !== $schedule->id) {
            abort(404);
        }
        if (! $draft) {
            abort_if($request->filled('form'), 404);
            $draft = ['schedule_id' => $schedule->id, 'data' => null, 'quoted_price' => null];
            $forms = $request->session()->get('reservation_forms', []);
            $forms[$token] = $draft;
            $request->session()->put('reservation_forms', array_slice($forms, -20, null, true));
        }
        $this->ownerHash($request);
        $quantity = old('quantity', $request->input('quantity', $draft['data']['quantity'] ?? 0));
        $quantity = is_scalar($quantity) ? max(0, min(config('reservations.max_tickets'), (int) $quantity)) : 0;
        $available = $schedule->publicAvailableSeats();
        $quantityNotice = $quantity > $available
            ? 'Kapasitas tidak mencukupi. Tersedia '.$available.' tiket. Silakan kurangi jumlah tiket.' : '';

        return $this->page('customer.reservations.create', [
            'event' => EventCatalog::present($schedule), 'token' => $token, 'quantity' => $quantity,
            'data' => $draft['data'] ?? [], 'maxTickets' => config('reservations.max_tickets'),
            'alerts' => $draft['alerts'] ?? [],
            'quantityNotice' => $quantityNotice,
        ]);
    }

    public function preview(ReservationRequest $request, string $slug): RedirectResponse
    {
        $schedule = EventSchedule::visibleToCustomer()->withAvailability()->where('slug', $slug)->firstOrFail();
        $token = $request->validated('form_token');
        $draft = $this->draft($request, $token);
        abort_unless($draft['schedule_id'] === $schedule->id, 404);
        if (isset($draft['reservation_id'])) {
            $request->session()->put('last_reservation_id', $draft['reservation_id']);

            return to_route('reservations.result');
        }
        if ($schedule->status !== EventSchedule::PUBLISHED || $schedule->hasStarted()) {
            $request->session()->put('reservation_forms.'.$token.'.alerts', ['Jadwal ini tidak menerima reservasi.']);
            throw ValidationException::withMessages(['reservation' => 'Jadwal ini tidak menerima reservasi.']);
        }
        $available = $schedule->publicAvailableSeats();
        if ($request->integer('quantity') > $available) {
            $message = 'Kapasitas tidak mencukupi. Tersedia '.$available.' tiket. Silakan kurangi jumlah tiket.';
            $request->session()->put('reservation_forms.'.$token.'.alerts', [$message]);
            throw ValidationException::withMessages(['quantity' => $message]);
        }
        $request->session()->put('reservation_forms.'.$token, [
            ...$draft, 'data' => $request->safe()->except(['form_token']), 'quoted_price' => $schedule->price,
            'quote_token' => (string) Str::uuid(), 'alerts' => [],
        ]);

        return to_route('reservations.summary', $token);
    }

    public function summary(Request $request, string $token): Response
    {
        $draft = $this->draft($request, $token);
        abort_unless(is_array($draft['data']), 404);
        $schedule = EventSchedule::whereKey($draft['schedule_id'])->firstOrFail();

        return $this->page('customer.reservations.summary', [
            'event' => EventCatalog::present($schedule->loadAvailability()), 'data' => $draft['data'], 'token' => $token,
            'unitPrice' => $draft['quoted_price'], 'total' => $draft['quoted_price'] * (int) $draft['data']['quantity'],
            'alerts' => $draft['alerts'] ?? [],
            'quoteToken' => $draft['quote_token'],
        ]);
    }

    public function store(Request $request, string $token, ReserveSeats $reserve): RedirectResponse
    {
        $draft = $this->draft($request, $token);
        abort_unless(is_array($draft['data']), 404);
        try {
            $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Setujui data dan total terbaru sebelum konfirmasi.']);
            if (! isset($draft['reservation_id']) && (! is_string($request->input('quote_token'))
                || ! hash_equals($draft['quote_token'], $request->input('quote_token')))) {
                throw ValidationException::withMessages(['price' => 'Ringkasan telah diperbarui. Tinjau total terbaru lalu konfirmasikan kembali.']);
            }
            $reservation = $reserve->confirm($draft['schedule_id'], $draft['data'], $draft['quoted_price'], $token, $this->ownerHash($request));
        } catch (ReservationPriceChanged $exception) {
            $request->session()->put('reservation_forms.'.$token.'.quoted_price', $exception->newPrice);
            $request->session()->put('reservation_forms.'.$token.'.quote_token', (string) Str::uuid());
            $request->session()->put('reservation_forms.'.$token.'.alerts', [$exception->getMessage()]);

            return to_route('reservations.summary', $token)->withErrors(['price' => $exception->getMessage()]);
        } catch (ValidationException $exception) {
            $request->session()->put('reservation_forms.'.$token.'.alerts', collect($exception->errors())->flatten()->all());

            return to_route('reservations.summary', $token)->withErrors($exception->errors());
        }
        $request->session()->put('reservation_forms.'.$token.'.reservation_id', $reservation->id);
        $request->session()->put('last_reservation_id', $reservation->id);

        return to_route('reservations.result');
    }

    public function result(Request $request): Response|RedirectResponse
    {
        $reservation = Reservation::with(['schedule', 'tickets', 'payments'])->find($request->session()->get('last_reservation_id'));
        if (! $reservation || ! app(ReservationAccess::class)->allowed($request, $reservation)) {
            return to_route('reservations.lookup');
        }

        return $this->page('customer.reservations.result', compact('reservation'));
    }

    private function draft(Request $request, string $token): array
    {
        $draft = $request->session()->get('reservation_forms.'.$token);
        abort_unless(is_array($draft), 404);

        return $draft;
    }

    private function ownerHash(Request $request): string
    {
        if (! $request->session()->has('reservation_owner')) {
            $request->session()->put('reservation_owner', Str::random(64));
        }

        return hash('sha256', $request->session()->get('reservation_owner'));
    }

    private function page(string $view, array $data): Response
    {
        return response(view($view, $data))->header('Cache-Control', 'private, no-store');
    }
}
