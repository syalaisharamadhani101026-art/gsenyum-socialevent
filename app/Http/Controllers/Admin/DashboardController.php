<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardRequest;
use App\Models\EventSchedule;
use App\Support\AdminNavigation;
use App\Support\DashboardSummary;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardSummary $summary): View
    {
        $filters = $request->validated();

        return view('admin.dashboard', [
            'groups' => AdminNavigation::groups(),
            'filters' => $filters,
            'schedules' => EventSchedule::orderByDesc('date')->orderByDesc('id')->get(['id', 'title', 'date']),
            'selectedSchedule' => ! empty($filters['schedule_id']) ? EventSchedule::findOrFail($filters['schedule_id']) : null,
            'dashboardDemo' => DB::connection()->getDatabaseName() === 'senyumin_defense_demo',
            ...DB::transaction(fn (): array => $summary->forPeriod($filters)),
        ]);
    }
}
