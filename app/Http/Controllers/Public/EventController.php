<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));

        $events = Event::published()
            ->with(['coverMedia', 'relatedNews'])
            ->when(in_array($statusFilter, ['upcoming', 'ongoing', 'completed', 'cancelled'], true), function ($q) use ($statusFilter): void {
                $q->where('event_status', $statusFilter);
            })
            ->orderBy('starts_at', $statusFilter === 'completed' ? 'desc' : 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('pages.informasi.agenda', compact('events', 'statusFilter'));
    }

    public function show(string $slug): View
    {
        $event = Event::published()
            ->with(['coverMedia', 'relatedNews'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.informasi.agenda-detail', compact('event'));
    }
}
