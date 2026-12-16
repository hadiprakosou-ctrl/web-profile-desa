<?php

namespace App\Models;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

class VillageComplaint extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_code',
        'category',
        'priority',
        'title',
        'description',
        'location_note',
        'administrative_unit_id',
        'reporter_name',
        'reporter_phone_encrypted',
        'reporter_phone_last4',
        'reporter_phone_hash',
        'reporter_email',
        'is_anonymous',
        'privacy_consent',
        'attachment_media_id',
        'resolution_media_id',
        'status',
        'is_public_summary',
        'admin_response',
        'internal_note',
        'rejection_reason',
        'ip_hash',
        'handled_by',
        'submitted_at',
        'verified_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'priority' => ComplaintPriority::class,
            'status' => ComplaintStatus::class,
            'is_anonymous' => 'boolean',
            'privacy_consent' => 'boolean',
            'is_public_summary' => 'boolean',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function administrativeUnit(): BelongsTo
    {
        return $this->belongsTo(AdministrativeUnit::class, 'administrative_unit_id');
    }

    public function attachmentMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'attachment_media_id');
    }

    public function resolutionMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'resolution_media_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'handled_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VillageComplaintLog::class, 'village_complaint_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public static function normalizeWhatsapp(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    public static function hashPhone(string $normalizedPhone): string
    {
        return hash_hmac('sha256', trim($normalizedPhone), (string) config('app.key'));
    }

    public function decryptedPhone(): string
    {
        try {
            return Crypt::decryptString((string) $this->reporter_phone_encrypted);
        } catch (Throwable) {
            return '';
        }
    }

    public function maskedPhone(): string
    {
        $phone = $this->decryptedPhone();
        $len = strlen($phone);
        if ($len < 6) {
            return '****'.$this->reporter_phone_last4;
        }

        return substr($phone, 0, 4).str_repeat('*', max(4, $len - 8)).substr($phone, -4);
    }

    public function matchesLastFourPhone(string $lastFour): bool
    {
        $clean = preg_replace('/\D/', '', $lastFour) ?? '';

        return strlen($clean) === 4
            && strlen((string) $this->reporter_phone_last4) === 4
            && hash_equals((string) $this->reporter_phone_last4, $clean);
    }

    public function publicReporterLabel(): string
    {
        if ($this->is_anonymous) {
            return 'Warga Anonim';
        }

        $name = trim((string) $this->reporter_name);
        if ($name === '') {
            return 'Warga Desa';
        }

        return Str::mask($name, '*', 2, max(0, mb_strlen($name) - 3));
    }

    public function whatsappHref(): ?string
    {
        $phone = $this->decryptedPhone();
        if ($phone === '') {
            return null;
        }

        $statusLabel = $this->status->label();
        $message = "Halo {$this->reporter_name}, pembaruan pengaduan Anda dengan kode tiket *{$this->ticket_code}* (*{$this->title}*): saat ini berstatus *{$statusLabel}*.";
        if (filled($this->admin_response)) {
            $message .= "\n\nTanggapan Pemerintah Desa:\n".trim((string) $this->admin_response);
        }
        $message .= "\n\nPantau progres lengkap di portal layanan desa.";

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }
}
