<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));

        $messages = ContactMessage::query()
            ->with('handler')
            ->when(in_array($status, ['unread', 'read', 'replied', 'archived'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.kontak.index', compact('messages', 'status'));
    }

    public function updateStatus(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unread,read,replied,archived'],
        ]);

        $oldStatus = $contactMessage->status;

        $contactMessage->update([
            'status' => $validated['status'],
            'handled_by' => Auth::guard('admin')->id(),
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'contact_messages',
            entityId: $contactMessage->id,
            summary: "Mengubah status pesan kontak #{$contactMessage->id} menjadi {$validated['status']}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $validated['status']],
        );

        return redirect()
            ->route('admin.kontak.index')
            ->with('success', 'Status pesan kontak berhasil diperbarui.');
    }
}
