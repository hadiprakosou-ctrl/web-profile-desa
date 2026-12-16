<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateComplaintRequest;
use App\Models\AdminUser;
use App\Models\VillageComplaint;
use App\Services\Complaint\VillageComplaintService;
use App\Support\PrivateAssetResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintManagementController extends Controller
{
    public function __construct(
        private readonly VillageComplaintService $complaintService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $categoryFilter = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $query = VillageComplaint::query()->with(['administrativeUnit', 'handler']);

        if ($statusFilter !== '' && ComplaintStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($categoryFilter !== '' && ComplaintCategory::tryFrom($categoryFilter) !== null) {
            $query->where('category', $categoryFilter);
        }

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('ticket_code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('reporter_name', 'like', $like);
            });
        }

        $complaints = $query
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = [
            'all' => VillageComplaint::query()->count(),
            'submitted' => VillageComplaint::query()->where('status', ComplaintStatus::Submitted->value)->count(),
            'in_progress' => VillageComplaint::query()->whereIn('status', [ComplaintStatus::Verified->value, ComplaintStatus::InProgress->value])->count(),
            'resolved' => VillageComplaint::query()->where('status', ComplaintStatus::Resolved->value)->count(),
        ];

        $statuses = ComplaintStatus::cases();
        $categories = ComplaintCategory::cases();

        return view('admin.pengaduan.index', compact(
            'complaints',
            'summaryCounts',
            'statuses',
            'categories',
            'statusFilter',
            'categoryFilter',
            'search'
        ));
    }

    public function show(VillageComplaint $complaint): View
    {
        $complaint->load(['administrativeUnit', 'attachmentMedia', 'resolutionMedia', 'handler', 'logs.actor']);

        $statuses = ComplaintStatus::cases();
        $priorities = ComplaintPriority::cases();
        $waUrl = $complaint->whatsappHref();

        return view('admin.pengaduan.show', compact('complaint', 'statuses', 'priorities', 'waUrl'));
    }

    public function update(UpdateComplaintRequest $request, VillageComplaint $complaint): RedirectResponse
    {
        /** @var AdminUser $admin */
        $admin = Auth::guard('admin')->user();

        try {
            $updated = $this->complaintService->updateByAdmin(
                complaint: $complaint,
                admin: $admin,
                data: $request->validated(),
                resolutionAttachment: $request->file('resolution_attachment'),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['resolution_attachment' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.pengaduan.show', $updated)
            ->with('success', "Pengaduan {$updated->ticket_code} diperbarui menjadi status: {$updated->status->label()}.");
    }

    public function previewAttachment(VillageComplaint $complaint, string $kind): StreamedResponse
    {
        return $this->serveAttachment($complaint, $kind, inline: true);
    }

    public function downloadAttachment(VillageComplaint $complaint, string $kind): StreamedResponse
    {
        return $this->serveAttachment($complaint, $kind, inline: false);
    }

    private function serveAttachment(VillageComplaint $complaint, string $kind, bool $inline): StreamedResponse
    {
        $asset = $kind === 'tindak-lanjut' ? $complaint->resolutionMedia : $complaint->attachmentMedia;
        $ext = strtolower(pathinfo((string) $asset?->stored_name, PATHINFO_EXTENSION) ?: 'pdf');
        $filename = $complaint->ticket_code.'-'.($kind === 'tindak-lanjut' ? 'tindak-lanjut' : 'lampiran').'.'.$ext;

        return PrivateAssetResponder::stream($asset, $filename, $inline);
    }
}
