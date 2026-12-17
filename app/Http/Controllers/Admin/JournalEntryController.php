<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Support\AdminNavigation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalEntryController extends Controller
{
    public function show(Request $request, JournalEntry $journal): View
    {
        $reports = ['journal' => 'Jurnal Umum', 'ledger' => 'Buku Besar', 'expenses' => 'Laporan Beban',
            'revenue' => 'Laporan Pendapatan', 'profit-loss' => 'Laba Rugi'];
        $origin = $request->query('report');
        $origin = is_string($origin) && isset($reports[$origin]) ? $origin : 'journal';
        $filterKeys = ['from', 'to', 'schedule_id', 'page'];
        if ($origin === 'ledger') {
            $filterKeys[] = 'account_id';
        } elseif ($origin === 'expenses') {
            $filterKeys[] = 'group';
            $filterKeys[] = 'account_id';
        } elseif ($origin === 'revenue') {
            $filterKeys[] = 'q';
        }
        $returnFilters = array_filter($request->only($filterKeys), fn (mixed $value): bool => is_string($value) || is_int($value));

        return view('admin.reports.journal-show', ['groups' => AdminNavigation::groups(), 'module' => 'jurnal-umum',
            'returnUrl' => route('admin.reports.'.$origin, $returnFilters), 'returnLabel' => $reports[$origin],
            'journal' => $journal->load(['lines', 'schedule.completedBy', 'expense', 'payment', 'reservation', 'advanceJournal', 'postedBy'])]);
    }
}
