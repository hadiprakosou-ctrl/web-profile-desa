<?php

namespace App\Models;

use App\Enums\LetterDocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterDocument extends Model
{
    protected $fillable = [
        'letter_application_id',
        'letter_requirement_id',
        'media_asset_id',
        'document_label',
        'verification_status',
        'reviewer_note',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => LetterDocumentStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(LetterApplication::class, 'letter_application_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(LetterRequirement::class, 'letter_requirement_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'verified_by');
    }
}
