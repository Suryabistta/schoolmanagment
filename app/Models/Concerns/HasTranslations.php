<?php

namespace App\Models\Concerns;

use Mews\Purifier\Facades\Purifier;

/**
 * Optional translations of school-written text in a "translations" JSON column: {"ne": {"title": "…"}}.
 * tr('title') gives the Nepali text on the Nepali site when the school entered one, else the original.
 * Fields listed in $translatableHtml are sanitized like App\Casts\CleanHtml when set.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
        $this->mergeFillable(['translations']);
    }

    public function tr(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $value = $locale !== 'en' ? ($this->translations[$locale][$field] ?? null) : null;

        return filled($value) ? $value : $this->{$field};
    }

    /** @param  array<string, array<string, ?string>>  $translations  e.g. ['ne' => ['title' => '…']] */
    public function setTranslations(array $translations): static
    {
        $clean = [];
        foreach ($translations as $locale => $fields) {
            foreach ((array) $fields as $field => $value) {
                if (filled($value)) {
                    $clean[$locale][$field] = in_array($field, $this->translatableHtml ?? [], true) ? Purifier::clean((string) $value) : trim((string) $value);
                }
            }
        }
        $this->translations = $clean ?: null;

        return $this;
    }
}
