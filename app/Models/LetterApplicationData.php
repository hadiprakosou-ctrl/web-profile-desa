<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterApplicationData extends Model
{
    protected $table = 'letter_application_data';

    protected $fillable = [
        'letter_application_id',
        'field_key',
        'field_label',
        'field_type',
        'value_text',
        'value_json',
        'is_sensitive',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'value_json' => 'array',
            'is_sensitive' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(LetterApplication::class, 'letter_application_id');
    }
}
