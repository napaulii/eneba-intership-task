<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Lightweight product name search, no external search engine needed.
 *
 *  1. Partial, case-insensitive match: every word typed must appear in the name (SQL LIKE).
 *  2. If that finds nothing, typo tolerance: compare each typed word with each word of every
 *     product name using Levenshtein distance (number of single-character edits).
 *
 * The catalog is small, so step 2 is cheap. With a large catalog you would switch to
 * PostgreSQL's pg_trgm extension or a search engine, but the API would stay the same.
 */
class ProductSearch
{
    /**
     * @return array<int, int> matching product ids, best match first (empty when nothing matches)
     */
    public function matchingIds(string $term): array
    {
        $tokens = $this->tokens($term);
        if ($tokens === []) {
            return [];
        }

        $query = Product::query();
        foreach ($tokens as $token) {
            $like = '%'.addcslashes($token, '%_\\').'%';
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$like]);
        }
        $names = $query->pluck('name', 'id');
        $fuzzy = false;

        if ($names->isEmpty()) {
            $fuzzy = true;
            $names = Product::query()->pluck('name', 'id')
                ->filter(fn (string $name) => $this->fuzzyMatches($name, $tokens));
        }

        return $names
            ->map(fn (string $name) => $this->score($name, $tokens, $fuzzy))
            ->sort()   // lowest score = best match; sort() keeps ids as keys
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** @return list<string> lowercase ASCII words, e.g. "Baldur's Gate" => ["baldur", "s", "gate"] */
    private function tokens(string $text): array
    {
        $text = Str::lower(Str::ascii($text));

        return array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $text) ?: [],
            fn (string $t) => $t !== '',
        ));
    }

    /** Max allowed typos grows with word length (short words must match exactly). */
    private function tolerance(string $token): int
    {
        return match (true) {
            strlen($token) <= 3 => 0,
            strlen($token) <= 6 => 1,
            default => 2,
        };
    }

    /** @param list<string> $tokens */
    private function fuzzyMatches(string $name, array $tokens): bool
    {
        $words = $this->tokens($name);

        foreach ($tokens as $token) {
            $matched = false;
            foreach ($words as $word) {
                if ($this->distance($token, $word) <= $this->tolerance($token)) {
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                return false;
            }
        }

        return true;
    }

    /** Edit distance to the whole word, or to its beginning (so "cyberp" still matches "cyberpunk"). */
    private function distance(string $token, string $word): int
    {
        return min(
            levenshtein($token, $word),
            levenshtein($token, substr($word, 0, strlen($token))),
        );
    }

    /** @param list<string> $tokens */
    private function score(string $name, array $tokens, bool $fuzzy): int
    {
        $normalized = implode(' ', $this->tokens($name));
        $typed = implode(' ', $tokens);

        if ($fuzzy) {
            return 100 + levenshtein($typed, substr($normalized, 0, strlen($typed)));
        }

        return match (true) {
            str_starts_with($normalized, $typed) => 0,                                  // "elden" -> Elden Ring
            collect($tokens)->every(fn ($t) => $this->wordStartsWith($normalized, $t)) => 1, // "ring" -> Elden Ring
            default => 2,                                                                // matched in the middle of a word
        };
    }

    private function wordStartsWith(string $normalized, string $token): bool
    {
        foreach (explode(' ', $normalized) as $word) {
            if (str_starts_with($word, $token)) {
                return true;
            }
        }

        return false;
    }
}
