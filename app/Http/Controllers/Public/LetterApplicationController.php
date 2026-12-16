<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreLetterApplicationRequest;
use App\Models\LetterApplication;
use App\Models\LetterType;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Services\Letter\LetterApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class LetterApplicationController extends Controller
{
    public function __construct(
        private readonly LetterApplicationService $letterService,
    ) {}

    public function index(): View
    {
        $this->ensureModuleEnabled();

        $letterTypes = LetterType::query()
            ->active()
            ->withCount('requirements')
            ->get();

        $profile = VillageProfile::current();

        return view('pages.pelayanan.index', compact('letterTypes', 'profile'));
    }

    public function create(string $slug): View
    {
        $this->ensureModuleEnabled();

        $letterType = LetterType::query()
            ->active()
            ->with(['requirements', 'activeTemplate'])
            ->where('slug', $slug)
            ->firstOrFail();

        $profile = VillageProfile::current();

        return view('pages.pelayanan.create', compact('letterType', 'profile'));
    }

    public function store(StoreLetterApplicationRequest $request, string $slug): RedirectResponse
    {
        $this->ensureModuleEnabled();

        $letterType = $request->letterType();
        $validated = $request->validated();

        try {
            $application = $this->letterService->submit(
                letterType: $letterType,
                baseData: $validated,
                dynamicFields: $validated['fields'] ?? [],
                uploadedFiles: $request->file('documents', []) ?? [],
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['documents' => $e->getMessage()]);
        }

        return redirect()
            ->route('pelayanan.surat.index')
            ->with('success', "Pengajuan {$letterType->name} Anda telah dikirim ke Pemerintah Desa! Petugas akan memverifikasi berkas dan mengirimkan pemberitahuan melalui WhatsApp ke nomor {$application->whatsapp_number} apabila surat sudah disetujui dan siap diambil di kantor desa.");
    }

    public function verify(string $verificationCode): View
    {
        $application = LetterApplication::query()
            ->with(['letterType'])
            ->where('verification_code', strtoupper(trim($verificationCode)))
            ->first();

        $profile = VillageProfile::current();

        return view('pages.pelayanan.verify', compact('application', 'profile', 'verificationCode'));
    }

    private function ensureModuleEnabled(): void
    {
        if (! SiteSetting::isEnabled('module_letter_submission_enabled', true)) {
            abort(404);
        }
    }
}
