<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProfanityFilter
{
    private const CACHE_KEY = 'profanity-filter:terms';

    /**
     * Matches whole words/phrases only, so "Ana" is not blocked by "anal"
     * while "Fulano Merda" is blocked by "merda".
     */
    public function containsProfanity(string $text): bool
    {
        $haystack = self::normalize($text);

        foreach ($this->terms() as $term) {
            if (preg_match('/(?<![a-z0-9])'.preg_quote($term, '/').'(?![a-z0-9])/', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<string>
     */
    private function terms(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => DB::table('blacklist')
            ->whereNull('deleted_at')
            ->pluck('name')
            ->map(fn (string $term) => self::normalize($term))
            ->filter()
            ->unique()
            ->values()
            ->all());
    }

    private static function normalize(string $value): string
    {
        $ascii = Str::lower(Str::ascii($value));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? '');
    }
}
