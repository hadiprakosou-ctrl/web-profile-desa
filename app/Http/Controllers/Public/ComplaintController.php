<?php

namespace App\Http\Controllers\Public;

use App\Enums\AdministrativeUnitType;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreComplaintRequest;
use App\Models\AdministrativeUnit;
use App\Models\SiteSetting;
use App\Models\VillageComplaint;
use App\Models\VillageProfile;
use App\Services\Complaint\VillageComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ComplaintController extends Controller
{
    public function __construct(
        private readonly VillageComplaintService $complaintService,
    ) {}

    public function index(Request $request): View
    {
        $this->ensureModuleEnabled();

        $selectedCategory = trim((string) $request->query('kategori', ''));

        $publicSummariesQuery = VillageComplaint::query()
            ->with(['administrativeUnit'])
            ->where('is_public_summary', true)
            ->whereIn('status', [
                ComplaintStatus::Verified->value,
                ComplaintStatus::InProgress->value,
                ComplaintStatus::Resolved->value,
            ]);

        if ($selectedCategory !== '' && ComplaintCategory::tryFrom($selectedCategory) !== null) {
            $publicSummariesQuery->where('category', $selectedCategory);
        }

        $publicSummaries = $publicSummariesQuery
            ->orderByDesc('resolved_at')
            ->orderByDesc('submitted_at')
            ->paginate(9)
            ->withQueryString();

        $stats = [
            'total' => VillageComplaint::query()->count(),
            'in_progress' => VillageComplaint::query()->whereIn('status', [
                ComplaintStatus::Submitted->value,
                ComplaintStatus::Verified->value,
                ComplaintStatus::InProgress->value,
            ])->count(),
            'resolved' => VillageComplaint::query()->where('status', ComplaintStatus::Resolved->value)->count(),
        ];

        $categories = ComplaintCategory::cases();
        $units = AdministrativeUnit::query()
            ->where('is_active', true)
            ->whereIn('unit_type', [AdministrativeUnitType::Dusun->value, AdministrativeUnitType::Rw->value])
            ->orderBy('sort_order')
            ->orderBy('unit_name')
            ->get();

        $profile = VillageProfile::current();

        return view('pages.pelayanan.pengaduan.index', compact(
            'publicSummaries',
            'stats',
            'categories',
            'selectedCategory',
            'units',
            'profile'
        ));
    }

    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $this->ensureModuleEnabled();

        try {
            $complaint = $this->complaintService->submit(
                data: $request->validated(),
                attachment: $request->file('attachment'),
                ipAddress: $request->ip(),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['attachment' => $e->getMessage()]);
        }

        return redirect()
            ->route('pelayanan.pengaduan.index')
            ->with('success', "Pengaduan Anda ({$complaint->ticket_code}) berhasil dikirim ke Pemerintah Desa! Petugas desa akan meninjau laporan Anda dan menghubungi melalui WhatsApp apabila diperlukan tindak lanjut.");
    }

    private function ensureModuleEnabled(): void
    {
        if (! SiteSetting::isEnabled('module_complaints_enabled', true)) {
            abort(404);
        }
    }
}
