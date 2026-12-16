<?php

namespace App\Services\Letter;

use App\Enums\LetterApplicationStatus;
use App\Enums\LetterDeliveryMode;
use App\Enums\LetterDocumentStatus;
use App\Models\AdminUser;
use App\Models\LetterApplication;
use App\Models\LetterApplicationData;
use App\Models\LetterDocument;
use App\Models\LetterRequirement;
use App\Models\LetterStatusHistory;
use App\Models\LetterType;
use App\Services\AuditLogService;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class LetterApplicationService
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly LetterTemplateRendererService $renderer,
        private readonly WhatsappNotificationService $whatsapp,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $baseData
     * @param  array<string, mixed>  $dynamicFields
     * @param  array<string, UploadedFile>  $uploadedFiles
     */
    public function submit(
        LetterType $letterType,
        array $baseData,
        array $dynamicFields,
        array $uploadedFiles,
    ): LetterApplication {
        $letterType->loadMissing('requirements');

        return DB::transaction(function () use ($letterType, $baseData, $dynamicFields, $uploadedFiles): LetterApplication {
            $nik = preg_replace('/\D/', '', (string) $baseData['nik']) ?? '';
            $kk = preg_replace('/\D/', '', (string) $baseData['kk_number']) ?? '';

            $application = LetterApplication::query()->create([
                'registration_number' => $this->generateRegistrationNumber(),
                'verification_code' => strtoupper(Str::random(16)),
                'letter_type_id' => $letterType->id,
                'applicant_name' => trim((string) $baseData['applicant_name']),
                'nik_encrypted' => Crypt::encryptString($nik),
                'nik_hash' => LetterApplication::hashIdentityNumber($nik),
                'kk_encrypted' => Crypt::encryptString($kk),
                'kk_hash' => LetterApplication::hashIdentityNumber($kk),
                'birth_place' => trim((string) $baseData['birth_place']),
                'birth_date' => $baseData['birth_date'],
                'gender' => $baseData['gender'],
                'address' => trim((string) $baseData['address']),
                'whatsapp_number' => $this->normalizeWhatsapp((string) $baseData['whatsapp_number']),
                'email' => filled($baseData['email'] ?? null) ? trim((string) $baseData['email']) : null,
                'purpose' => trim((string) $baseData['purpose']),
                'status' => LetterApplicationStatus::Submitted->value,
                'delivery_mode' => LetterDeliveryMode::OfficePickup->value,
                'applicant_note' => filled($baseData['applicant_note'] ?? null) ? trim((string) $baseData['applicant_note']) : null,
                'submitted_at' => now(),
                'retention_until' => now()->addDays((int) config('desa.letters.retention_days', 90)),
            ]);

            foreach ($letterType->fieldDefinitions() as $index => $field) {
                $key = (string) ($field['key'] ?? '');
                if ($key === '') {
                    continue;
                }
                $type = (string) ($field['type'] ?? 'text');
                $isSensitive = (bool) ($field['sensitive'] ?? false);
                $rawValue = $dynamicFields[$key] ?? null;

                $valueText = null;
                $valueJson = null;

                if ($type === 'repeater' && is_array($rawValue)) {
                    $cleanRows = [];
                    foreach ($rawValue as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $filtered = array_map(fn ($v) => trim((string) $v), $row);
                        if (implode('', $filtered) !== '') {
                            $cleanRows[] = $filtered;
                        }
                    }
                    $valueJson = $cleanRows;
                } elseif (is_scalar($rawValue)) {
                    $str = trim((string) $rawValue);
                    if ($str !== '') {
                        $valueText = $isSensitive ? Crypt::encryptString($str) : $str;
                    }
                }

                LetterApplicationData::query()->create([
                    'letter_application_id' => $application->id,
                    'field_key' => $key,
                    'field_label' => (string) ($field['label'] ?? $key),
                    'field_type' => $type,
                    'value_text' => $valueText,
                    'value_json' => $valueJson,
                    'is_sensitive' => $isSensitive,
                    'sort_order' => ($index + 1) * 10,
                ]);
            }

            foreach ($letterType->requirements as $requirement) {
                $file = $uploadedFiles[$requirement->code] ?? null;
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $asset = $this->mediaStorage->uploadPrivateLetterDocument(
                    file: $file,
                    altText: $requirement->label,
                    caption: $application->registration_number.' - '.$requirement->code,
                );

                LetterDocument::query()->create([
                    'letter_application_id' => $application->id,
                    'letter_requirement_id' => $requirement->id,
                    'media_asset_id' => $asset->id,
                    'document_label' => $requirement->label,
                    'verification_status' => LetterDocumentStatus::Pending->value,
                ]);
            }

            $wa = $this->whatsapp->dispatchOrPrepare($application);

            LetterStatusHistory::query()->create([
                'letter_application_id' => $application->id,
                'from_status' => null,
                'to_status' => LetterApplicationStatus::Submitted->value,
                'actor_type' => 'applicant',
                'actor_id' => null,
                'actor_name' => $application->applicant_name,
                'note' => 'Pengajuan surat dikirim melalui portal publik.',
                'wa_payload_summary' => $wa['message'],
                'created_at' => now(),
            ]);

            return $application->fresh(['letterType', 'dataItems', 'documents.mediaAsset', 'histories']);
        });
    }

    /**
     * @param  array<string, UploadedFile>  $uploadedFiles
     */
    public function submitRevision(
        LetterApplication $application,
        array $uploadedFiles,
        ?string $applicantNote = null,
    ): LetterApplication {
        if (! $application->status->canApplicantRevise()) {
            throw new InvalidArgumentException('Pengajuan tidak berada pada status Perlu Perbaikan.');
        }

        $application->loadMissing(['letterType.requirements', 'documents']);

        return DB::transaction(function () use ($application, $uploadedFiles, $applicantNote): LetterApplication {
            $requirementsByCode = $application->letterType->requirements->keyBy('code');

            foreach ($uploadedFiles as $code => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                /** @var LetterRequirement|null $requirement */
                $requirement = $requirementsByCode->get($code);
                if (! $requirement) {
                    continue;
                }

                $asset = $this->mediaStorage->uploadPrivateLetterDocument(
                    file: $file,
                    altText: $requirement->label,
                    caption: $application->registration_number.' - revisi - '.$code,
                );

                $existingDoc = $application->documents->firstWhere('letter_requirement_id', $requirement->id);
                if ($existingDoc) {
                    $oldAsset = $existingDoc->mediaAsset;
                    $existingDoc->update([
                        'media_asset_id' => $asset->id,
                        'verification_status' => LetterDocumentStatus::Pending->value,
                        'reviewer_note' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                    ]);
                    if ($oldAsset) {
                        $this->mediaStorage->deleteIfUnreferenced($oldAsset);
                    }
                } else {
                    LetterDocument::query()->create([
                        'letter_application_id' => $application->id,
                        'letter_requirement_id' => $requirement->id,
                        'media_asset_id' => $asset->id,
                        'document_label' => $requirement->label,
                        'verification_status' => LetterDocumentStatus::Pending->value,
                    ]);
                }
            }

            $fromStatus = $application->status->value;
            $application->update([
                'status' => LetterApplicationStatus::Submitted->value,
                'applicant_note' => filled($applicantNote) ? trim($applicantNote) : $application->applicant_note,
            ]);

            LetterStatusHistory::query()->create([
                'letter_application_id' => $application->id,
                'from_status' => $fromStatus,
                'to_status' => LetterApplicationStatus::Submitted->value,
                'actor_type' => 'applicant',
                'actor_id' => null,
                'actor_name' => $application->applicant_name,
                'note' => filled($applicantNote) ? 'Perbaikan pemohon: '.trim($applicantNote) : 'Pemohon mengirimkan perbaikan berkas.',
                'created_at' => now(),
            ]);

            return $application->fresh(['letterType', 'documents.mediaAsset', 'histories']);
        });
    }

    public function verifyDocument(
        LetterDocument $document,
        LetterDocumentStatus $status,
        AdminUser $admin,
        ?string $note = null,
    ): void {
        $document->update([
            'verification_status' => $status->value,
            'reviewer_note' => filled($note) ? trim($note) : null,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $this->audit->record(
            action: 'verify_document',
            entityType: 'letter_document',
            entityId: $document->id,
            summary: "Verifikasi dokumen {$document->document_label} menjadi {$status->label()}",
            newValues: ['verification_status' => $status->value],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function transitionByAdmin(
        LetterApplication $application,
        string $action,
        AdminUser $admin,
        array $payload = [],
        ?UploadedFile $signedDocument = null,
    ): LetterApplication {
        $application->loadMissing(['letterType.activeTemplate', 'dataItems', 'documents']);

        return DB::transaction(function () use ($application, $action, $admin, $payload, $signedDocument): LetterApplication {
            $currentStatus = $application->status;
            $fromStatus = $currentStatus->value;
            $adminNote = filled($payload['admin_note'] ?? null) ? trim((string) $payload['admin_note']) : null;
            $revisionNote = filled($payload['revision_note'] ?? null) ? trim((string) $payload['revision_note']) : $adminNote;
            $rejectionReason = filled($payload['rejection_reason'] ?? null) ? trim((string) $payload['rejection_reason']) : null;

            $isPendingDecision = in_array($currentStatus, [
                LetterApplicationStatus::Submitted,
                LetterApplicationStatus::UnderReview,
                LetterApplicationStatus::RevisionRequested,
            ], true);

            $updates = [];
            $historyNote = $adminNote;

            if ($action === 'mark_reviewed') {
                if (! $isPendingDecision) {
                    throw ValidationException::withMessages([
                        'action' => 'Pengajuan berstatus '.$currentStatus->label().' tidak dapat ditandai ulang sebagai pemeriksaan berkas.',
                    ]);
                }

                $updates = [
                    'status' => LetterApplicationStatus::UnderReview->value,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'admin_note' => $adminNote ?? $application->admin_note,
                ];
                $historyNote = $adminNote ?: ($currentStatus === LetterApplicationStatus::RevisionRequested
                    ? 'Perbaikan berkas diterima dan pengajuan siap diputuskan.'
                    : 'Berkas dinyatakan lengkap oleh petugas dan siap diputuskan.');
            } elseif ($action === 'request_revision') {
                if (! $isPendingDecision) {
                    throw ValidationException::withMessages([
                        'action' => 'Pengajuan berstatus '.$currentStatus->label().' sudah final dan tidak dapat dikembalikan untuk perbaikan.',
                    ]);
                }

                if (! filled($revisionNote)) {
                    throw ValidationException::withMessages([
                        'revision_note' => 'Catatan perbaikan berkas wajib diisi agar warga mengetahui kekurangannya.',
                    ]);
                }

                $updates = [
                    'status' => LetterApplicationStatus::RevisionRequested->value,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'admin_note' => $revisionNote,
                    'rejection_reason' => null,
                ];
                $historyNote = 'Meminta perbaikan berkas: '.$revisionNote;
            } elseif (in_array($action, ['approve', 'approve_and_generate'], true)) {
                if (! $isPendingDecision) {
                    throw ValidationException::withMessages([
                        'action' => 'Pengajuan berstatus '.$currentStatus->label().' sudah diproses sebelumnya dan tidak dapat disetujui ulang.',
                    ]);
                }

                $template = $application->letterType->activeTemplate;
                $officialNumber = filled($payload['official_letter_number'] ?? null)
                    ? trim((string) $payload['official_letter_number'])
                    : ($application->official_letter_number ?: ($template ? $this->renderer->generateOfficialLetterNumber($template) : null));
                $issuedAt = filled($payload['issued_date'] ?? null)
                    ? Carbon::parse((string) $payload['issued_date'])->setTimeFrom(now())
                    : now();

                $signedAssetId = $application->signed_document_media_id;
                if ($signedDocument instanceof UploadedFile) {
                    $signedAsset = $this->mediaStorage->uploadPrivateLetterDocument(
                        file: $signedDocument,
                        altText: 'Surat Selesai '.$application->registration_number,
                        caption: $officialNumber ?? $application->registration_number,
                        uploadedBy: $admin->id,
                    );
                    $signedAssetId = $signedAsset->id;
                }

                $application->official_letter_number = $officialNumber;
                $application->approved_at = $issuedAt;
                $renderedHtml = $template
                    ? $this->renderer->render($application, $template, $officialNumber)
                    : $application->rendered_letter_html;

                $updates = [
                    'status' => LetterApplicationStatus::Approved->value,
                    'delivery_mode' => LetterDeliveryMode::OfficePickup->value,
                    'official_letter_number' => $officialNumber,
                    'rendered_letter_html' => $renderedHtml,
                    'signed_document_media_id' => $signedAssetId,
                    'reviewed_by' => $application->reviewed_by ?? $admin->id,
                    'reviewed_at' => $application->reviewed_at ?? now(),
                    'approved_by' => $admin->id,
                    'approved_at' => $issuedAt,
                    'ready_at' => now(),
                    'rejection_reason' => null,
                    'admin_note' => $adminNote ?? $application->admin_note,
                ];
                $historyNote = $adminNote ?: "Pengajuan disetujui ({$officialNumber}) dan siap dicetak / diambil di kantor desa.";
            } elseif ($action === 'reject') {
                if (! $isPendingDecision) {
                    throw ValidationException::withMessages([
                        'action' => 'Pengajuan berstatus '.$currentStatus->label().' sudah final dan tidak dapat ditolak.',
                    ]);
                }

                $updates = [
                    'status' => LetterApplicationStatus::Rejected->value,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $rejectionReason ?: 'Permohonan belum memenuhi syarat ketentuan desa.',
                    'retention_until' => now()->addDays((int) config('desa.letters.retention_days', 90)),
                ];
                $historyNote = $updates['rejection_reason'];
            } elseif ($action === 'complete') {
                if (! in_array($currentStatus, [LetterApplicationStatus::Approved, LetterApplicationStatus::ReadyForPickup], true)) {
                    throw ValidationException::withMessages([
                        'action' => 'Hanya pengajuan yang sudah disetujui / siap diambil yang dapat ditandai selesai.',
                    ]);
                }

                $updates = [
                    'status' => LetterApplicationStatus::Completed->value,
                    'completed_at' => now(),
                    'admin_note' => $adminNote ?? $application->admin_note,
                ];
                $historyNote = $adminNote ?: 'Surat telah diserahkan kepada pemohon dan pengajuan ditandai selesai.';
            } else {
                throw new InvalidArgumentException("Aksi pemrosesan surat tidak dikenal: {$action}");
            }

            $application->update($updates);
            $fresh = $application->fresh(['letterType', 'dataItems', 'documents.mediaAsset', 'signedDocumentMedia', 'histories']);

            $waSummary = null;
            if (in_array($fresh->status, [
                LetterApplicationStatus::RevisionRequested,
                LetterApplicationStatus::Approved,
                LetterApplicationStatus::Rejected,
            ], true)) {
                $wa = $this->whatsapp->dispatchOrPrepare($fresh);
                $waSummary = $wa['message'];
            }

            LetterStatusHistory::query()->create([
                'letter_application_id' => $fresh->id,
                'from_status' => $fromStatus,
                'to_status' => $fresh->status->value,
                'actor_type' => 'admin',
                'actor_id' => $admin->id,
                'actor_name' => $admin->name,
                'note' => $historyNote,
                'wa_payload_summary' => $waSummary,
                'created_at' => now(),
            ]);

            $this->audit->record(
                action: 'letter_'.$action,
                entityType: 'letter_application',
                entityId: $fresh->id,
                summary: "Mengubah status pengajuan {$fresh->registration_number} ke {$fresh->status->label()}",
                oldValues: ['status' => $fromStatus],
                newValues: [
                    'status' => $fresh->status->value,
                    'official_letter_number' => $fresh->official_letter_number,
                ],
            );

            return $fresh;
        });
    }

    public function normalizeWhatsapp(string $input): string
    {
        $digits = preg_replace('/\D/', '', $input) ?? '';
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    private function generateRegistrationNumber(): string
    {
        $year = now()->format('Y');
        $seq = LetterApplication::withTrashed()->whereYear('created_at', $year)->count() + 1;

        do {
            $candidate = 'SRT-'.$year.'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $exists = LetterApplication::withTrashed()->where('registration_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
