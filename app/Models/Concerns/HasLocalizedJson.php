<?php

namespace App\Models\Concerns;

/**
 * JSON columns keyed by locale ({"vi": "...", "en": "...", "de": "..."}), T-018.
 */
trait HasLocalizedJson
{
    /**
     * Value of a localized column for a locale: requested locale, then English, then Vietnamese.
     */
    public function localized(string $field, ?string $locale = null): ?string
    {
        $values = (array) ($this->{$field} ?? []);
        $locale ??= app()->getLocale();

        foreach ([$locale, 'en', 'vi'] as $code) {
            if (isset($values[$code]) && trim((string) $values[$code]) !== '') {
                return (string) $values[$code];
            }
        }

        return null;
    }
}
