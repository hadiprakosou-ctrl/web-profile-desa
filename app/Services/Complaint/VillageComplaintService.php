<?php

namespace App\Services\Complaint;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Models\AdminUser;
use App\Models\VillageComplaint;
use App\Models\VillageComplaintLog;
use App\Services\AuditLogService;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class VillageComplaintService
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(
        array $data,
        ?UploadedFile $attachment = null,
        ?string $ipAddress = null,
    ): VillageComplaint {
        return DB::transaction(function () use ($data, $attachment, $ipAddress): VillageComplaint {
            $ticketCode = $this->generateTicketCode();
            $normalizedPhone = VillageComplaint::normalizeWhatsapp((string) ($data['reporter_whatsapp'] ?? ''));

            $attachmentMediaId = null;
            if ($attachment instanceof UploadedFile) {
                $asset = $this->mediaStorage->uploadPrivateComplaintAttachment(
                    file: $attachment,
                    altText: 'Lampiran Aduan '.$ticketCode,
                    caption: $ticketCode,
                );
                $attachmentMediaId = $asset->id;
            }

            $complaint = VillageComplaint::query()->create([
                'ticket_code' => $ticketCode,
                'category' => (string) $data['category'],
                'priority' => ComplaintPriority::tryFrom((string) ($data['priority'] ?? ''))?->value ?? ComplaintPriority::Normal->value,
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'location_note' => filled($data['location_note'] ?? null) ? trim((string) $data['location_note']) : null,
                'administrative_unit_id' => $data['administrative_unit_id'] ?? null,
                'reporter_name' => trim((string) $data['reporter_name']),
                'reporter_phone_encrypted' => Crypt::encryptString($normalizedPhone),
                'reporter_phone_last4' => substr($normalizedPhone, -4),
                'reporter_phone_hash' => VillageComplaint::hashPhone($normalizedPhone),
                'reporter_email' => filled($data['reporter_email'] ?? null) ? trim((string) $data['reporter_email']) : null,
                'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
                'privacy_consent' => (bool) ($data['privacy_consent'] ?? true),
                'attachment_media_id' => $attachmentMediaId,
                'status' => ComplaintStatus::Submitted->value,
                'is_public_summary' => false,
                'ip_hash' => $ipAddress ? hash_hmac('sha256', $ipAddress, (string) config('app.key')) : null,
                'submitted_at' => now(),
            ]);

            VillageComplaintLog::query()->create([
                'village_complaint_id' => $complaint->id,
                'from_status' => null,
                'to_status' => ComplaintStatus::Submitted->value,
                'public_note' => 'Pengaduan diterima oleh sistem dan menunggu verifikasi perangkat desa.',
                'actor_type' => 'reporter',
                'actor_name' => $complaint->is_anonymous ? 'Pelapor (Anonim)' : $complaint->reporter_name,
                'created_at' => now(),
            ]);

            return $complaint->fresh(['administrativeUnit', 'attachmentMedia', 'logs']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(
        VillageComplaint $complaint,
        AdminUser $admin,
        array $data,
        ?UploadedFile $resolutionAttachment = null,
    ): VillageComplaint {
        return DB::transaction(function () use ($complaint, $admin, $data, $resolutionAttachment): VillageComplaint {
            $oldValues = [
                'status' => $complaint->status->value,
                'priority' => $complaint->priority->value,
                'is_public_summary' => $complaint->is_public_summary,
            ];

            $newStatus = ComplaintStatus::from((string) $data['status']);
            $newPriority = ComplaintPriority::from((string) ($data['priority'] ?? $complaint->priority->value));

            $canPublish = $admin->can('complaints.publish');
            $isPublicSummary = $canPublish
                ? (bool) ($data['is_public_summary'] ?? false)
                : $complaint->is_public_summary;

            $resolutionMediaId = $complaint->resolution_media_id;
            if ($resolutionAttachment instanceof UploadedFile) {
                $oldResolutionAsset = $complaint->resolutionMedia;
                $newAsset = $this->mediaStorage->uploadPrivateComplaintAttachment(
                    file: $resolutionAttachment,
                    altText: 'Bukti Tindak Lanjut '.$complaint->ticket_code,
                    caption: $complaint->ticket_code.' - tindak lanjut',
                    uploadedBy: $admin->id,
                );
                $resolutionMediaId = $newAsset->id;
                if ($oldResolutionAsset) {
                    $complaint->update(['resolution_media_id' => $resolutionMediaId]);
                    $this->mediaStorage->deleteIfUnreferenced($oldResolutionAsset);
                }
            }

            $publicNote = trim((string) ($data['public_note'] ?? ''));
            if ($publicNote === '') {
                $publicNote = match ($newStatus) {
                    ComplaintStatus::Verified => 'Pengaduan telah diverifikasi dan diteruskan ke bidang terkait.',
                    ComplaintStatus::InProgress => 'Pengaduan sedang ditindaklanjuti oleh perangkat desa.',
                    ComplaintStatus::Resolved => 'Pengaduan telah selesai ditindaklanjuti.',
                    ComplaintStatus::Rejected => 'Pengaduan ditutup/ditolak sesuai hasil verifikasi.',
                    default => 'Status pengaduan diperbarui oleh petugas desa.',
                };
            }

            $adminResponse = filled($data['admin_response'] ?? null)
                ? trim((string) $data['admin_response'])
                : ($newStatus === ComplaintStatus::Rejected && filled($data['rejection_reason'] ?? null)
                    ? trim((string) $data['rejection_reason'])
                    : $complaint->admin_response);

            $internalNote = array_key_exists('internal_note', $data)
                ? (filled($data['internal_note']) ? trim((string) $data['internal_note']) : null)
                : $complaint->internal_note;

            $rejectionReason = $newStatus === ComplaintStatus::Rejected
                ? (filled($data['rejection_reason'] ?? null) ? trim((string) $data['rejection_reason']) : $complaint->rejection_reason)
                : null;

            $complaint->update([
                'status' => $newStatus->value,
                'priority' => $newPriority->value,
                'is_public_summary' => $isPublicSummary,
                'admin_response' => $adminResponse,
                'internal_note' => $internalNote,
                'rejection_reason' => $rejectionReason,
                'resolution_media_id' => $resolutionMediaId,
                'handled_by' => $admin->id,
                'verified_at' => in_array($newStatus, [ComplaintStatus::Verified, ComplaintStatus::InProgress, ComplaintStatus::Resolved], true)
                    ? ($complaint->verified_at ?? now())
                    : $complaint->verified_at,
                'resolved_at' => $newStatus === ComplaintStatus::Resolved
                    ? ($complaint->resolved_at ?? now())
                    : ($newStatus === ComplaintStatus::Rejected ? null : $complaint->resolved_at),
            ]);

            VillageComplaintLog::query()->create([
                'village_complaint_id' => $complaint->id,
                'from_status' => $oldValues['status'],
                'to_status' => $newStatus->value,
                'public_note' => mb_substr($publicNote, 0, 500),
                'internal_note' => filled($data['internal_note'] ?? null) ? mb_substr(trim((string) $data['internal_note']), 0, 500) : null,
                'actor_type' => 'admin',
                'acted_by' => $admin->id,
                'actor_name' => $admin->name,
                'created_at' => now(),
            ]);

            $this->audit->record(
                action: 'update',
                entityType: 'village_complaints',
                entityId: $complaint->id,
                summary: "Tindak lanjut pengaduan {$complaint->ticket_code} menjadi {$newStatus->label()}",
                oldValues: $oldValues,
                newValues: [
                    'status' => $newStatus->value,
                    'priority' => $newPriority->value,
                    'is_public_summary' => $isPublicSummary,
                ],
            );

            return $complaint->fresh(['administrativeUnit', 'attachmentMedia', 'resolutionMedia', 'handler', 'logs']);
        });
    }

    private function generateTicketCode(): string
    {
        $year = now()->format('Y');
        $prefix = "ADU-{$year}-";

        $latest = VillageComplaint::withTrashed()
            ->where('ticket_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('ticket_code');

        $next = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $exists = VillageComplaint::withTrashed()->where('ticket_code', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function categoryOptions(): array
    {
        return array_map(
            static fn (ComplaintCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
            ComplaintCategory::cases()
        );
    }
}
