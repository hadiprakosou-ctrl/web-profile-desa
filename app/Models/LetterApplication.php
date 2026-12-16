<?php

namespace App\Models;

use App\Enums\LetterApplicationStatus;
use App\Enums\LetterDeliveryMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class LetterApplication extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'registration_number',
        'verification_code',
        'letter_type_id',
        'applicant_name',
        'nik_encrypted',
        'nik_hash',
        'kk_encrypted',
        'kk_hash',
        'birth_place',
        'birth_date',
        'gender',
        'address',
        'whatsapp_number',
        'email',
        'purpose',
        'status',
        'delivery_mode',
        'official_letter_number',
        'rendered_letter_html',
        'signed_document_media_id',
        'wa_notification_status',
        'wa_notified_at',
        'applicant_note',
        'admin_note',
        'rejection_reason',
        'reviewed_by',
        'approved_by',
        'submitted_at',
        'reviewed_at',
        'approved_at',
        'ready_at',
        'completed_at',
        'retention_until',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'status' => LetterApplicationStatus::class,
            'delivery_mode' => LetterDeliveryMode::class,
            'wa_notified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'retention_until' => 'datetime',
        ];
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'letter_type_id');
    }

    public function dataItems(): HasMany
    {
        return $this->hasMany(LetterApplicationData::class, 'letter_application_id')->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LetterDocument::class, 'letter_application_id')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LetterStatusHistory::class, 'letter_application_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function signedDocumentMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'signed_document_media_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'approved_by');
    }

    public static function hashIdentityNumber(string $digits): string
    {
        return hash_hmac('sha256', trim($digits), (string) config('app.key'));
    }

    public function decryptedNik(): string
    {
        try {
            return Crypt::decryptString((string) $this->nik_encrypted);
        } catch (Throwable) {
            return '';
        }
    }

    public function decryptedKk(): string
    {
        try {
            return Crypt::decryptString((string) $this->kk_encrypted);
        } catch (Throwable) {
            return '';
        }
    }

    public function maskedNik(): string
    {
        return self::maskIdentity($this->decryptedNik());
    }

    public function maskedKk(): string
    {
        return self::maskIdentity($this->decryptedKk());
    }

    public static function maskIdentity(string $digits): string
    {
        $len = strlen($digits);
        if ($len < 8) {
            return str_repeat('*', max(4, $len));
        }

        return substr($digits, 0, 4).str_repeat('*', $len - 8).substr($digits, -4);
    }

    public function matchesLastFourNik(string $lastFour): bool
    {
        $nik = $this->decryptedNik();
        $clean = preg_replace('/\D/', '', $lastFour) ?? '';

        return strlen($nik) === 16 && strlen($clean) === 4 && hash_equals(substr($nik, -4), $clean);
    }

    /**
     * @return array<string, mixed>
     */
    public function dataMap(): array
    {
        $map = [];
        foreach ($this->dataItems as $item) {
            $map[$item->field_key] = $item->value_json !== null ? $item->value_json : $item->value_text;
        }

        return $map;
    }

    public function whatsappHref(?string $customMessage = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->whatsapp_number) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $url = 'https://wa.me/'.$digits;
        if ($customMessage !== null && trim($customMessage) !== '') {
            $url .= '?text='.rawurlencode(trim($customMessage));
        }

        return $url;
    }
}
