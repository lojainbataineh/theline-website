<?php

namespace App\Models\Concerns;

/**
 * Columns stored as <field>_ar and <field>_en. Arabic is the default language; English falls back to Arabic.
 */
trait HasTranslations
{
    public function tr(string $field, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $value = $this->getAttribute($field.'_'.($locale === 'en' ? 'en' : 'ar'));

        if (blank($value) && $locale === 'en') {
            $value = $this->getAttribute($field.'_ar');
        }

        return (string) $value;
    }
}
