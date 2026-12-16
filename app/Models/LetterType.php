<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LetterType extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'name',
        'short_name',
        'category',
        'description',
        'is_priority',
        'requires_special_verification',
        'supports_digital_signature',
        'form_schema_json',
        'legal_notice',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_priority' => 'boolean',
            'requires_special_verification' => 'boolean',
            'supports_digital_signature' => 'boolean',
            'form_schema_json' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(LetterRequirement::class, 'letter_type_id')->orderBy('sort_order');
    }

    public function templates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class, 'letter_type_id')->orderByDesc('version');
    }

    public function activeTemplate(): HasOne
    {
        return $this->hasOne(LetterTemplate::class, 'letter_type_id')
            ->where('is_active', true)
            ->orderByDesc('version');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(LetterApplication::class, 'letter_type_id');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fieldDefinitions(): array
    {
        return array_values(is_array($this->form_schema_json) ? $this->form_schema_json : []);
    }
}
