<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use HasTranslations;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['name' => 'array', 'summary' => 'array', 'details' => 'array', 'audience' => 'array', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function appointments(): BelongsToMany
    {
        return $this->belongsToMany(Appointment::class);
    }

    /** The page text split into paragraphs, in the current language. */
    public function detailParagraphs(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n\n", (string) $this->tr('details')))));
    }

    /** The "Who it's for" list in the current language (falls back to English). */
    public function audienceList(): array
    {
        $lists = $this->audience ?? [];

        return $lists[app()->getLocale()] ?? $lists[config('app.fallback_locale', 'en')] ?? [];
    }

    /** Public URL of the service's photo, or null when it has none. */
    public function photoUrl(): ?string
    {
        $path = 'images/services/'.$this->slug.'.webp';

        return is_file(public_path($path)) ? asset($path) : null;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
