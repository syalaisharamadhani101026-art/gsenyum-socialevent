<?php

namespace App\Support;

use App\Exceptions\ReservationPriceChanged;
use App\Models\EventSchedule;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as InputValidator;

class ReserveSeats
{
    public static function rules(): array
    {
        $max = config('reservations.max_tickets');

        return [
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_email' => ['required', 'string', 'email', 'max:255'],
            'buyer_whatsapp' => ['required', 'string', 'regex:/^\\+?[0-9]{8,15}$/'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$max],
            'holders' => ['required', 'array', 'list', 'min:1', 'max:'.$max],
            'holders.*' => ['required', 'string', 'max:150'],
            'special_requests' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'email' => 'Masukkan email pembeli yang valid.', 'integer' => 'Jumlah tiket harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.', 'max' => ':attribute melewati batas :max.',
            'array' => 'Daftar nama pemegang tiket tidak valid.', 'list' => 'Daftar nama pemegang tiket tidak valid.',
            'regex' => 'Nomor WhatsApp harus berisi 8–15 digit, boleh diawali +.',
            'uuid' => 'Formulir tidak valid. Buka kembali halaman reservasi.',
        ];
    }

    public static function attributes(): array
    {
        return ['buyer_name' => 'Nama pembeli', 'buyer_email' => 'Email pembeli', 'buyer_whatsapp' => 'Nomor WhatsApp',
            'quantity' => 'Jumlah tiket', 'holders' => 'Nama pemegang tiket', 'holders.*' => 'Nama pemegang tiket',
            'form_token' => 'Formulir reservasi'];
    }

    public static function checkNames(InputValidator $validator): void
    {
        if (! $validator->errors()->any()) {
            $data = $validator->getData();
            if (count($data['holders']) !== (int) $data['quantity']) {
                $validator->errors()->add('holders', 'Jumlah nama pemegang harus sama dengan jumlah tiket.');
            }
        }
    }

    /** @param array<string, mixed> $data */
    public function confirm(int $scheduleId, array $data, int $quotedPrice, string $formToken, string $ownerHash): Reservation
    {
        $data = Validator::make($data, self::rules(), self::messages(), self::attributes())->after(self::checkNames(...))->validate();

        return DB::transaction(function () use ($scheduleId, $data, $quotedPrice, $formToken, $ownerHash): Reservation {
            $schedule = EventSchedule::whereKey($scheduleId)->lockForUpdate()->firstOrFail();
            $existing = Reservation::where('form_token', $formToken)->first();
            if ($existing) {
                if ($existing->event_schedule_id !== $scheduleId || ! hash_equals($existing->owner_hash, $ownerHash)) {
                    throw ValidationException::withMessages(['reservation' => 'Formulir reservasi tidak valid.']);
                }

                return $existing;
            }
            if ($schedule->status !== EventSchedule::PUBLISHED || $schedule->hasStarted()) {
                throw ValidationException::withMessages(['reservation' => 'Jadwal ini tidak menerima reservasi.']);
            }
            if ($schedule->price !== $quotedPrice) {
                throw new ReservationPriceChanged($schedule->price);
            }
            $held = $schedule->reservations()->held()->lockForUpdate()->get(['quantity'])->sum('quantity');
            if ((int) $data['quantity'] > max(0, $schedule->capacity - $held)) {
                throw ValidationException::withMessages(['quantity' => 'Kuota tidak cukup. Sesuaikan jumlah tiket dan periksa kembali.']);
            }

            $reservation = new Reservation([
                ...collect($data)->only(['buyer_name', 'buyer_email', 'buyer_whatsapp', 'special_requests'])->all(),
                'quantity' => (int) $data['quantity'], 'unit_price' => $schedule->price,
                'total' => $schedule->price * (int) $data['quantity'],
                'expires_at' => now()->addMinutes(config('reservations.hold_minutes')),
            ]);
            $reservation->event_schedule_id = $schedule->id;
            $reservation->code = 'GS-'.now()->format('ym').'-'.strtoupper(bin2hex(random_bytes(8)));
            $reservation->form_token = $formToken;
            $reservation->owner_hash = $ownerHash;
            $reservation->status = Reservation::PENDING;
            $reservation->save();
            $reservation->tickets()->createMany(collect($data['holders'])->values()->map(fn (string $name, int $index): array => [
                'position' => $index + 1, 'holder_name' => $name,
            ])->all());

            return $reservation;
        }, 3);
    }
}
