<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $priority = trim((string) $request->query('prioritas', ''));

        $announcements = Announcement::activePublic()
            ->with('attachmentMedia')
            ->when(in_array($priority, ['penting', 'info'], true), fn ($q) => $q->where('priority', $priority))
            ->orderByRaw("CASE priority WHEN 'penting' THEN 1 ELSE 2 END")
            ->latest('starts_at')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('pages.informasi.pengumuman', compact('announcements', 'priority'));
    }

    public function show(string $slug): View
    {
        $announcement = Announcement::activePublic()
            ->with(['attachmentMedia', 'creator'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.informasi.pengumuman-detail', compact('announcement'));
    }
}
