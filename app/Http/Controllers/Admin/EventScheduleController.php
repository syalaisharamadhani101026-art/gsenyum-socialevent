<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventScheduleRequest;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use App\Support\AdminNavigation;
use App\Support\EventCompletion;
use App\Support\EventEvaluation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventScheduleController extends Controller
{
    public function index(): View
    {
        return view('admin.schedules.index', [
            'groups' => AdminNavigation::groups(), 'module' => 'jadwal-acara',
            'schedules' => EventSchedule::withSum('costs', 'amount')->orderByDesc('date')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $request->validate(['master_id' => ['nullable', 'integer', 'exists:event_masters,id']]);
        $id = old('event_master_id', $request->input('master_id'));
        $id = is_scalar($id) ? filter_var($id, FILTER_VALIDATE_INT) : false;

        return view('admin.schedules.form', [
            'groups' => AdminNavigation::groups(), 'module' => 'jadwal-acara',
            'schedule' => new EventSchedule,
            'masters' => EventMaster::orderBy('title')->orderBy('id')->get(['id', 'title']),
            'selectedMaster' => $id ? EventMaster::with(['costs', 'eventCategory'])->find($id) : null,
        ]);
    }

    public function store(EventScheduleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $master = EventMaster::whereKey($request->integer('event_master_id'))->lockForUpdate()->firstOrFail();
            $costs = $master->costs()->get();
            $amounts = $this->costAmounts($costs, $request->validated('costs', []));
            $schedule = new EventSchedule([
                ...$master->only(['title', 'category', 'description', 'image']),
                'category' => $master->categoryName(),
                ...$request->safe()->only(['date', 'start_time', 'end_time', 'location', 'price', 'capacity']),
            ]);
            $schedule->event_master_id = $master->id;
            $schedule->slug = Str::limit(Str::slug($master->title) ?: 'acara', 170, '').'-'.Str::uuid();
            $schedule->status = EventSchedule::DRAFT;
            $schedule->save();
            $schedule->costs()->createMany($costs->map(fn ($cost): array => [
                'name' => $cost->name, 'amount' => $amounts[$cost->id],
            ])->all());
        });

        return to_route('admin.schedules.index')->with('status', 'Jadwal berhasil disimpan sebagai Draf.');
    }

    public function edit(EventSchedule $schedule): View|RedirectResponse
    {
        if ($schedule->completed_at) {
            return to_route('admin.schedules.show', $schedule);
        }

        return view('admin.schedules.form', [
            'groups' => AdminNavigation::groups(), 'module' => 'jadwal-acara',
            'schedule' => $schedule->load('costs'), 'selectedMaster' => null, 'masters' => collect(),
        ]);
    }

    public function show(Request $request, EventSchedule $schedule, EventEvaluation $evaluation): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'expired', 'confirmed', 'review'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['q'] ?? '');
        $reservations = $schedule->reservations()->with('latestPayment');
        if ($search !== '') {
            $reservations->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', '%'.$search.'%')->orWhere('buyer_name', 'like', '%'.$search.'%');
            });
        }
        $status = $filters['status'] ?? '';
        if ($status === 'pending') {
            $reservations->where('status', 'pending')->held();
        } elseif ($status === 'expired') {
            $reservations->expired();
        } elseif (in_array($status, ['confirmed', 'review'], true)) {
            $reservations->where('status', $status);
        }

        return view('admin.schedules.show', ['groups' => AdminNavigation::groups(), 'module' => 'jadwal-acara',
            'schedule' => $schedule->load('completedBy'), 'search' => $search, 'status' => $status,
            'evaluation' => $evaluation->forSchedule($schedule),
            'financeReviews' => $evaluation->reviewsAvailable()
                ? $schedule->financeReviews()->with('reviewer')->orderByDesc('id')->get() : collect(),
            'reviewAvailable' => $evaluation->reviewsAvailable(),
            'reservationFilters' => array_filter($filters, fn (mixed $value): bool => $value !== null && $value !== ''),
            'reservations' => $reservations->latest('id')->paginate(15)->withQueryString()->fragment('reservasi-acara')]);
    }

    public function complete(Request $request, EventSchedule $schedule, EventCompletion $completion): RedirectResponse
    {
        $data = $request->validate(['confirm' => ['accepted'], 'occurred_on' => ['required', 'string']]);
        $completion->confirm($schedule, $data['occurred_on'], $request->user()->id);

        return to_route('admin.schedules.show', $schedule)->with('status', 'Pelaksanaan acara dikonfirmasi dan pendaftaran ditutup.');
    }

    public function update(EventScheduleRequest $request, EventSchedule $schedule): RedirectResponse
    {
        DB::transaction(function () use ($request, $schedule): void {
            $schedule = EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            abort_if($schedule->completed_at, 409, 'Jadwal yang sudah dikonfirmasi terlaksana bersifat baca saja.');
            $costs = $schedule->costs()->get();
            $held = $schedule->reservations()->held()->lockForUpdate()->get(['quantity'])->sum('quantity');
            if ($request->integer('capacity') < $held) {
                throw ValidationException::withMessages(['capacity' => 'Kuota tidak boleh lebih kecil dari jumlah kursi yang sedang ditahan.']);
            }
            $amounts = $this->costAmounts($costs, $request->validated('costs', []));
            $schedule->update($request->safe()->only(['date', 'start_time', 'end_time', 'location', 'price', 'capacity']));
            foreach ($costs as $cost) {
                $cost->update(['amount' => $amounts[$cost->id]]);
            }
        });

        return to_route('admin.schedules.index')->with('status', 'Jadwal dan estimasi biaya berhasil diperbarui.');
    }

    public function publish(Request $request, EventSchedule $schedule): RedirectResponse
    {
        return $this->transition($request, $schedule, EventSchedule::DRAFT, EventSchedule::PUBLISHED);
    }

    public function close(Request $request, EventSchedule $schedule): RedirectResponse
    {
        return $this->transition($request, $schedule, EventSchedule::PUBLISHED, EventSchedule::CLOSED);
    }

    private function transition(Request $request, EventSchedule $schedule, string $from, string $to): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Konfirmasikan perubahan status terlebih dahulu.']);
        DB::transaction(function () use ($schedule, $from, $to): void {
            $schedule = EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            if ($schedule->status !== $from) {
                throw ValidationException::withMessages(['status' => 'Status jadwal sudah berubah atau aksi ini tidak diizinkan. Muat ulang halaman.']);
            }
            $schedule->status = $to;
            $schedule->save();
        });

        return to_route('admin.schedules.index')->with('status', $to === EventSchedule::PUBLISHED
            ? 'Jadwal dipublikasikan dan sekarang tampil di katalog customer.'
            : 'Pendaftaran ditutup. Informasi jadwal tetap dapat dilihat di katalog.');
    }

    /** @param Collection<int, mixed> $costs
     * @param  array<int, array{id: int|string, amount: int|string}>  $submitted
     * @return array<int, int>
     */
    private function costAmounts(Collection $costs, array $submitted): array
    {
        $amounts = collect($submitted)->mapWithKeys(fn (array $row): array => [(int) $row['id'] => (int) $row['amount']]);
        if ($amounts->count() !== $costs->count() || $costs->pluck('id')->diff($amounts->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['costs' => 'Daftar estimasi tidak sesuai atau telah berubah. Buka ulang formulir untuk memuat data terbaru.']);
        }

        return $amounts->all();
    }
}
