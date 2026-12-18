<?php

namespace App\Models\Concerns;

/**
 * Minimal per-locale JSON attributes: {"en": "...", "ur": "..."}.
 * Read with $model->tr('name'); falls back to English.
 */
trait HasTranslations
{
    public function tr(string $attribute, ?string $locale = null): ?string
    {
        $values = $this->getAttribute($attribute);

        if (! is_array($values)) {
            return $values;
        }

        $locale ??= app()->getLocale();

        return $values[$locale] ?? $values[config('app.fallback_locale', 'en')] ?? reset($values) ?: null;
    }
}
