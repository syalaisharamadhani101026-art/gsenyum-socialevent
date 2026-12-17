<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventSchedule;
use App\Support\EventEvaluation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventFinanceReviewController extends Controller
{
    public function confirm(Request $request, EventSchedule $schedule, EventEvaluation $evaluation): RedirectResponse
    {
        abort_unless($evaluation->reviewsAvailable(), 503, 'Migrasi peninjauan keuangan belum diterapkan.');
        $data = $request->validate([
            'confirm' => ['accepted'],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
            'no_expense_reason' => ['nullable', 'string', 'min:10', 'max:2000'],
        ], ['confirm.accepted' => 'Centang konfirmasi setelah memeriksa seluruh sumber pencatatan.']);
        $evaluation->confirmReview($schedule, $request->user()->id, trim($data['note']),
            filled($data['no_expense_reason'] ?? null) ? trim($data['no_expense_reason']) : null);

        return to_route('admin.schedules.show', $schedule)->withFragment('evaluasi-acara')
            ->with('status', 'Kelengkapan data keuangan dicatat untuk evaluasi acara.');
    }

    public function reopen(Request $request, EventSchedule $schedule, EventEvaluation $evaluation): RedirectResponse
    {
        abort_unless($evaluation->reviewsAvailable(), 503, 'Migrasi peninjauan keuangan belum diterapkan.');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $evaluation->reopenReview($schedule, $request->user()->id, trim($data['reason']));

        return to_route('admin.schedules.show', $schedule)->withFragment('evaluasi-acara')
            ->with('status', 'Peninjauan dibuka kembali. Selesaikan perubahan data sebelum mengonfirmasi ulang.');
    }
}
