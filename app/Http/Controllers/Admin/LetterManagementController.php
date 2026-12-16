<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LetterApplicationStatus;
use App\Enums\LetterDocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessLetterApplicationRequest;
use App\Http\Requests\Admin\UpdateLetterTemplateRequest;
use App\Models\AdminUser;
use App\Models\LetterApplication;
use App\Models\LetterDocument;
use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\VillageProfile;
use App\Services\AuditLogService;
use App\Services\HtmlSanitizerService;
use App\Services\Letter\LetterApplicationService;
use App\Services\Letter\LetterTemplateRendererService;
use App\Services\Letter\WhatsappNotificationService;
use App\Support\PrivateAssetResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LetterManagementController extends Controller
{
    public function __construct(
        private readonly LetterApplicationService $letterService,
        private readonly LetterTemplateRendererService $renderer,
        private readonly WhatsappNotificationService $whatsapp,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $typeId = trim((string) $request->query('jenis', ''));
        [$search, $searchableText] = $this->normalizeSearchQuery($request);

        $queueGroups = [
            'perlu_diperiksa' => [
                LetterApplicationStatus::Submitted->value,
                LetterApplicationStatus::UnderReview->value,
            ],
            'perlu_perbaikan' => [
                LetterApplicationStatus::RevisionRequested->value,
            ],
            'siap_diambil' => [
                LetterApplicationStatus::Approved->value,
                LetterApplicationStatus::ReadyForPickup->value,
            ],
            'selesai' => [
                LetterApplicationStatus::Completed->value,
            ],
            'ditolak' => [
                LetterApplicationStatus::Rejected->value,
            ],
        ];
        $validStatuses = array_column(LetterApplicationStatus::cases(), 'value');

        $applications = LetterApplication::query()
            ->with(['letterType', 'reviewer', 'approver'])
            ->when(isset($queueGroups[$status]), fn ($q) => $q->whereIn('status', $queueGroups[$status]))
            ->when(! isset($queueGroups[$status]) && in_array($status, $validStatuses, true), fn ($q) => $q->where('status', $status))
            ->when(ctype_digit($typeId), fn ($q) => $q->where('letter_type_id', (int) $typeId))
            ->when($searchableText !== '', function ($q) use ($searchableText): void {
                $q->where(function ($sub) use ($searchableText): void {
                    $sub->where('registration_number', 'like', '%'.$searchableText.'%')
                        ->orWhere('applicant_name', 'like', '%'.$searchableText.'%')
                        ->orWhere('official_letter_number', 'like', '%'.$searchableText.'%');
                });
            })
            ->orderByRaw("CASE status
                WHEN 'submitted' THEN 1
                WHEN 'under_review' THEN 2
                WHEN 'revision_requested' THEN 3
                WHEN 'approved' THEN 4
                WHEN 'ready_for_pickup' THEN 5
                WHEN 'completed' THEN 6
                WHEN 'rejected' THEN 7
                ELSE 8 END")
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = LetterApplication::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $bucketCounts = [
            'all' => array_sum($statusCounts),
            'perlu_diperiksa' => (int) ($statusCounts['submitted'] ?? 0) + (int) ($statusCounts['under_review'] ?? 0),
            'perlu_perbaikan' => (int) ($statusCounts['revision_requested'] ?? 0),
            'siap_diambil' => (int) ($statusCounts['approved'] ?? 0) + (int) ($statusCounts['ready_for_pickup'] ?? 0),
            'selesai' => (int) ($statusCounts['completed'] ?? 0),
            'ditolak' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $letterTypes = LetterType::query()->orderBy('sort_order')->get(['id', 'name', 'short_name']);

        return view('admin.surat.index', compact(
            'applications',
            'statusCounts',
            'bucketCounts',
            'letterTypes',
            'status',
            'typeId',
            'search',
        ));
    }

    public function show(LetterApplication $application): View
    {
        $application->load([
            'letterType.requirements',
            'letterType.activeTemplate',
            'dataItems',
            'documents.mediaAsset',
            'documents.verifier',
            'signedDocumentMedia',
            'reviewer',
            'approver',
            'histories',
        ]);

        $decodedDynamicFields = $application->dataItems->map(function ($item): array {
            $value = $item->value_json ?? $item->value_text;
            if ($item->is_sensitive && is_string($value) && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (Throwable) {
                    // Tetap tampilkan aman bila dekripsi gagal
                }
            }

            return [
                'key' => $item->field_key,
                'label' => $item->field_label,
                'type' => $item->field_type,
                'sensitive' => (bool) $item->is_sensitive,
                'value' => $value,
            ];
        });

        $waMessage = $this->whatsapp->composeMessage($application);
        $waUrl = $application->whatsappHref($waMessage);
        $suggestedNumber = null;
        if (! $application->official_letter_number && $application->letterType?->activeTemplate) {
            $suggestedNumber = $this->renderer->generateOfficialLetterNumber($application->letterType->activeTemplate);
        }
        $defaultIssuedDate = ($application->approved_at ?? now())->format('Y-m-d');
        $placeholderWarnings = $this->renderer->detectPlaceholderWarnings();
        $nextPendingApplication = LetterApplication::query()
            ->whereIn('status', [
                LetterApplicationStatus::Submitted->value,
                LetterApplicationStatus::UnderReview->value,
            ])
            ->whereKeyNot($application->id)
            ->latest('submitted_at')
            ->latest('id')
            ->first(['id', 'registration_number', 'applicant_name']);

        return view('admin.surat.show', compact(
            'application',
            'decodedDynamicFields',
            'waMessage',
            'waUrl',
            'suggestedNumber',
            'defaultIssuedDate',
            'placeholderWarnings',
            'nextPendingApplication',
        ));
    }

    public function previewDocument(LetterApplication $application, LetterDocument $document): StreamedResponse
    {
        return $this->servePrivateDocument($application, $document, inline: true);
    }

    public function downloadDocument(LetterApplication $application, LetterDocument $document): StreamedResponse
    {
        return $this->servePrivateDocument($application, $document, inline: false);
    }

    private function servePrivateDocument(LetterApplication $application, LetterDocument $document, bool $inline): StreamedResponse
    {
        abort_unless((int) $document->letter_application_id === (int) $application->id, 404);

        $asset = $document->mediaAsset;
        $ext = strtolower(pathinfo((string) $asset?->stored_name, PATHINFO_EXTENSION) ?: 'pdf');
        $filename = $application->registration_number.'-'.($document->requirement?->code ?? 'berkas').'.'.$ext;

        return PrivateAssetResponder::stream($asset, $filename, $inline);
    }

    public function verifyDocument(Request $request, LetterApplication $application, LetterDocument $document): RedirectResponse
    {
        abort_unless((int) $document->letter_application_id === (int) $application->id, 404);

        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(array_column(LetterDocumentStatus::cases(), 'value'))],
            'reviewer_note' => ['nullable', 'string', 'max:300'],
        ]);

        /** @var AdminUser $admin */
        $admin = Auth::guard('admin')->user();
        $status = LetterDocumentStatus::from((string) $validated['verification_status']);

        $this->letterService->verifyDocument($document, $status, $admin, $validated['reviewer_note'] ?? null);

        return redirect()
            ->route('admin.surat.show', $application)
            ->with('success', "Status dokumen {$document->document_label} diperbarui menjadi {$status->label()}.");
    }

    public function process(ProcessLetterApplicationRequest $request, LetterApplication $application): RedirectResponse
    {
        /** @var AdminUser $admin */
        $admin = Auth::guard('admin')->user();
        $validated = $request->validated();

        $updated = $this->letterService->transitionByAdmin(
            application: $application,
            action: (string) $validated['action'],
            admin: $admin,
            payload: $validated,
        );

        $waMessage = $this->whatsapp->composeMessage($updated);
        $waUrl = $updated->whatsappHref($waMessage);
        $redirect = redirect()->route('admin.surat.show', $updated);

        if ($waUrl) {
            $redirect->with('wa_open_url', $waUrl);
        }

        if ($updated->status === LetterApplicationStatus::UnderReview) {
            return $redirect->with('success', "Berkas {$updated->registration_number} ditandai lengkap dan siap diputuskan.");
        }

        if ($updated->status === LetterApplicationStatus::RevisionRequested) {
            return $redirect->with('success', "Pengajuan {$updated->registration_number} dikembalikan ke pemohon untuk perbaikan berkas. Pemberitahuan WhatsApp siap dikirim.");
        }

        if ($updated->status === LetterApplicationStatus::Approved) {
            if ($updated->wa_notification_status === 'sent_gateway') {
                return $redirect->with('success', "Pengajuan {$updated->registration_number} DISETUJUI ({$updated->official_letter_number}). Notifikasi WhatsApp telah otomatis dikirim ke warga & surat siap dicetak.");
            }

            return $redirect->with('success', "Pengajuan {$updated->registration_number} DISETUJUI ({$updated->official_letter_number})! Langkah berikutnya: kirim kabar WhatsApp dan cetak surat untuk warga.");
        }

        if ($updated->status === LetterApplicationStatus::Completed) {
            return $redirect->with('success', "Pengajuan {$updated->registration_number} ditandai SELESAI (surat telah diserahkan ke warga).");
        }

        return $redirect->with('success', "Pengajuan {$updated->registration_number} DITOLAK. Pemberitahuan alasan penolakan siap dikirim via WhatsApp.");
    }

    public function printLetter(LetterApplication $application): View
    {
        $application->load(['letterType.activeTemplate', 'dataItems']);

        if (blank($application->rendered_letter_html) && $application->letterType?->activeTemplate) {
            $application->rendered_letter_html = $this->renderer->render(
                $application,
                $application->letterType->activeTemplate,
                $application->official_letter_number ?: 'DRAFT-PRATINJAU'
            );
        }

        $profile = VillageProfile::current();
        $signatoryName = $this->renderer->resolveHeadOfficialName();
        $placeholderWarnings = $this->renderer->detectPlaceholderWarnings($profile);

        return view('pages.pelayanan.digital-letter', compact('application', 'profile', 'signatoryName', 'placeholderWarnings'));
    }

    public function notifyWhatsapp(LetterApplication $application): RedirectResponse
    {
        $result = $this->whatsapp->dispatchOrPrepare($application);

        if ($result['status'] === 'ready_manual') {
            $application->update([
                'wa_notification_status' => 'logged_manual',
                'wa_notified_at' => now(),
            ]);

            return redirect()
                ->route('admin.surat.show', $application)
                ->with('success', 'Pesan WhatsApp siap dikirim. Klik tombol Buka WhatsApp Web/Aplikasi di panel notifikasi.')
                ->with('wa_open_url', $result['wa_url']);
        }

        if ($result['status'] === 'sent_gateway') {
            return redirect()
                ->route('admin.surat.show', $application)
                ->with('success', 'Notifikasi WhatsApp berhasil dikirim via API Gateway.');
        }

        return redirect()
            ->route('admin.surat.show', $application)
            ->withErrors(['whatsapp' => 'Pengiriman via API Gateway gagal; gunakan tautan manual WhatsApp di bawah.']);
    }

    public function templatesIndex(): View
    {
        $letterTypes = LetterType::query()
            ->with(['activeTemplate', 'requirements'])
            ->withCount('applications')
            ->orderBy('sort_order')
            ->get();

        return view('admin.surat.templates', compact('letterTypes'));
    }

    public function editTemplate(LetterType $letterType): View
    {
        $letterType->load(['activeTemplate', 'requirements']);

        return view('admin.surat.template-edit', compact('letterType'));
    }

    public function updateTemplate(UpdateLetterTemplateRequest $request, LetterType $letterType): RedirectResponse
    {
        $validated = $request->validated();
        $adminId = Auth::guard('admin')->id();

        $letterType->update([
            'is_active' => $request->boolean('is_active'),
            'supports_digital_signature' => $request->boolean('supports_digital_signature'),
            'legal_notice' => $validated['legal_notice'] ?? null,
        ]);

        $template = $letterType->activeTemplate;
        $cleanedBody = $this->sanitizer->clean((string) $validated['body_html']);

        if ($template) {
            $template->update([
                'numbering_format' => trim((string) $validated['numbering_format']),
                'subject_line' => trim((string) $validated['subject_line']),
                'body_html' => $cleanedBody,
                'closing_note' => $validated['closing_note'] ?? null,
                'signatory_title' => trim((string) $validated['signatory_title']),
                'updated_by' => $adminId,
            ]);
        } else {
            LetterTemplate::query()->create([
                'letter_type_id' => $letterType->id,
                'code' => 'TPL-'.$letterType->code,
                'name' => 'Template '.$letterType->name,
                'numbering_format' => trim((string) $validated['numbering_format']),
                'subject_line' => trim((string) $validated['subject_line']),
                'body_html' => $cleanedBody,
                'closing_note' => $validated['closing_note'] ?? null,
                'signatory_title' => trim((string) $validated['signatory_title']),
                'version' => 1,
                'is_active' => true,
                'updated_by' => $adminId,
            ]);
        }

        $this->audit->record(
            action: 'update',
            entityType: 'letter_template',
            entityId: $letterType->id,
            summary: "Memperbarui template surat {$letterType->name}",
        );

        return redirect()
            ->route('admin.surat.templates.edit', $letterType)
            ->with('success', "Template {$letterType->name} berhasil diperbarui.");
    }
}
