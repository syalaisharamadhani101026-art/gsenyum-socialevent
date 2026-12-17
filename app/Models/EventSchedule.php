<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EventScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'category', 'description', 'image', 'date', 'start_time', 'end_time', 'location', 'price', 'capacity'])]
class EventSchedule extends Model
{
    /** @use HasFactory<EventScheduleFactory> */
    use HasFactory;

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const CLOSED = 'closed';

    public const STATUSES = [self::DRAFT => 'Draf', self::PUBLISHED => 'Tayang', self::CLOSED => 'Pendaftaran Ditutup'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'price' => 'integer', 'capacity' => 'integer', 'occurred_on' => 'immutable_date', 'completed_at' => 'immutable_datetime'];
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function financeReviews(): HasMany
    {
        return $this->hasMany(EventFinanceReview::class);
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date->format('Y-m-d').' '.$this->start_time, 'Asia/Jakarta');
    }

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date->format('Y-m-d').' '.$this->end_time, 'Asia/Jakarta');
    }

    public function readyToComplete(): bool
    {
        return ! $this->completed_at && in_array($this->status, [self::PUBLISHED, self::CLOSED], true)
            && now('Asia/Jakarta')->greaterThanOrEqualTo($this->endsAt());
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(EventMaster::class, 'event_master_id');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(EventScheduleCost::class)->orderBy('id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(EventExpense::class);
    }

    #[Scope]
    protected function withAvailability(Builder $query): void
    {
        $query->withSum(['reservations as held_seats' => fn (Builder $query) => $query->held()], 'quantity');
    }

    public function loadAvailability(): static
    {
        return $this->loadSum(['reservations as held_seats' => fn (Builder $query) => $query->held()], 'quantity');
    }

    public function hasStarted(): bool
    {
        return now('Asia/Jakarta')->greaterThanOrEqualTo($this->startsAt());
    }

    public function availableSeats(): int
    {
        $held = array_key_exists('held_seats', $this->getAttributes())
            ? (int) $this->held_seats : (int) $this->reservations()->held()->sum('quantity');

        return max(0, $this->capacity - $held);
    }

    public function publicAvailableSeats(): int
    {
        return $this->hasStarted() ? 0 : $this->availableSeats();
    }

    #[Scope]
    protected function visibleToCustomer(Builder $query): void
    {
        $query->whereIn('status', [self::PUBLISHED, self::CLOSED]);
    }

    #[Scope]
    protected function offeredToCustomer(Builder $query): void
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $query->where('status', self::PUBLISHED)
            ->whereDate('date', '>=', $now->startOfMonth()->format('Y-m-d'))
            ->whereDate('date', '<', $now->startOfMonth()->addMonth()->format('Y-m-d'))
            ->where(function (Builder $query) use ($now): void {
                $query->whereDate('date', '>', $now->format('Y-m-d'))
                    ->orWhere(fn (Builder $today) => $today->whereDate('date', $now->format('Y-m-d'))
                        ->whereTime('start_time', '>', $now->format('H:i:s')));
            })
            ->where('capacity', '>', Reservation::selectRaw('COALESCE(SUM(quantity), 0)')
                ->whereColumn('event_schedule_id', $query->qualifyColumn('id'))->held());
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status];
    }
}
