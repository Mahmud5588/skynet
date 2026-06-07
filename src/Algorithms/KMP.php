<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

/**
 * Knuth-Morris-Pratt (KMP) string pattern matching.
 *
 * Searches large passenger manifests for a name pattern. KMP pre-computes a
 * "longest proper prefix that is also a suffix" (LPS / failure) table for the
 * pattern, so after a mismatch it never re-examines characters of the text —
 * the text pointer only ever moves forward.
 *
 * Complexity:  O(m) to build the table + O(n) to scan the text = O(n + m),
 *              versus O(n·m) for the naive shift-by-one approach.
 */
final class KMP
{
    public int $comparisons = 0;

    /**
     * Returns every start index (0-based) where $pattern occurs in $text.
     * Matching is case-insensitive to suit name lookups.
     *
     * @return array<int,int>
     */
    public function search(string $text, string $pattern): array
    {
        $this->comparisons = 0;
        $matches = [];

        if ($pattern === '') {
            return $matches;
        }

        $text    = strtolower($text);
        $pattern = strtolower($pattern);
        $n = strlen($text);
        $m = strlen($pattern);

        $lps = $this->buildLps($pattern);

        $i = 0; // index into text
        $j = 0; // index into pattern
        while ($i < $n) {
            $this->comparisons++;
            if ($text[$i] === $pattern[$j]) {
                $i++;
                $j++;
                if ($j === $m) {
                    $matches[] = $i - $j;
                    $j = $lps[$j - 1]; // continue searching for overlapping matches
                }
            } elseif ($j > 0) {
                $j = $lps[$j - 1];     // fall back using the table, don't rewind text
            } else {
                $i++;
            }
        }
        return $matches;
    }

    /**
     * Builds the failure table for the pattern.
     * @return array<int,int>
     */
    public function buildLps(string $pattern): array
    {
        $m   = strlen($pattern);
        $lps = array_fill(0, $m, 0);
        $len = 0;
        $i   = 1;
        while ($i < $m) {
            if ($pattern[$i] === $pattern[$len]) {
                $lps[$i++] = ++$len;
            } elseif ($len > 0) {
                $len = $lps[$len - 1];
            } else {
                $lps[$i++] = 0;
            }
        }
        return $lps;
    }
}
