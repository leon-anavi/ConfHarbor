<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Services;

/**
 * Every lang/<code>.json file is a selectable language. English is the source
 * language: its strings are the translation keys.
 */
class Translations
{
    /** @return array<string, string> code => native language name */
    public static function locales(): array
    {
        $locales = ['en' => 'English'];
        foreach (glob(lang_path('*.json')) ?: [] as $file) {
            $code = basename($file, '.json');
            $locales[$code] = self::strings($code)['_name'] ?? $code;
        }

        return $locales;
    }

    /** @return array<string, string> */
    public static function strings(string $locale): array
    {
        $file = lang_path(basename($locale).'.json');

        return is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    }
}
