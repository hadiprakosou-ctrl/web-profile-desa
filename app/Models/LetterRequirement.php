<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterRequirement extends Model
{
    protected $fillable = [
        'letter_type_id',
        'code',
        'label',
        'description',
        'is_required',
        'accepted_mimes',
        'max_size_kb',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'max_size_kb' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'letter_type_id');
    }

    public function acceptedExtensionsLabel(): string
    {
        $map = [
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPG/JPEG',
            'image/png' => 'PNG',
        ];

        $parts = array_filter(array_map('trim', explode(',', (string) $this->accepted_mimes)));
        $labels = array_map(fn (string $mime): string => $map[$mime] ?? strtoupper($mime), $parts);

        return implode(', ', array_unique($labels));
    }
}
