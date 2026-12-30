<?php

namespace Tests\Feature;

use App\Services\Translations;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    /** Strings used in the interface and the server code. */
    private function sourceStrings(): array
    {
        $keys = [];
        foreach ([resource_path('js'), app_path()] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                preg_match_all('/(?<![\w>])(?:t|__)\(\s*\'((?:[^\'\\\\]|\\\\.)+)\'/u', file_get_contents($file), $matches);
                array_push($keys, ...array_map('stripslashes', $matches[1]));
            }
        }
        // Proposal notification texts are selected before being translated.
        preg_match_all("/'((?:You|Proposal|We|Congratulations|Your|Unfortunately)[^'\\n]*:(?:title|event)[^'\\n]*)'/", file_get_contents(app_path('Notifications/ProposalNotification.php')), $matches);

        return array_values(array_unique([...$keys, ...$matches[1]]));
    }

    public function test_every_language_file_is_complete(): void
    {
        $locales = array_diff(array_keys(Translations::locales()), ['en']);
        $this->assertNotEmpty($locales);

        foreach ($locales as $locale) {
            $missing = array_values(array_diff($this->sourceStrings(), array_keys(Translations::strings($locale))));
            $this->assertSame([], $missing, "Missing strings in lang/{$locale}.json");
        }
    }
}
