<?php

namespace App\Http\Controllers;

use App\Models\EventSchedule;
use App\Support\EventCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function home(): View
    {
        $events = EventSchedule::offeredToCustomer()->withAvailability()->orderBy('date')->orderBy('start_time')->orderBy('id')->limit(4)->get()->map(EventCatalog::present(...));

        return view('customer.home', compact('events'));
    }

    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = trim($validated['q'] ?? '');
        $schedules = EventSchedule::offeredToCustomer()->withAvailability();
        if ($query !== '') {
            $schedules->whereRaw('LOWER(title) LIKE ? ESCAPE \'!\'', ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query)).'%']);
        }
        $events = $schedules->orderBy('date')->orderBy('start_time')->orderBy('id')->paginate(12)->withQueryString();
        $events->setCollection($events->getCollection()->map(EventCatalog::present(...)));

        return view('customer.catalog', compact('events', 'query'));
    }

    public function show(string $slug): View
    {
        $schedule = EventSchedule::visibleToCustomer()->withAvailability()->where('slug', $slug)->firstOrFail();

        return view('customer.detail', ['event' => EventCatalog::present($schedule)]);
    }
}
