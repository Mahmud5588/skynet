<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

/**
 * QuickSort and MergeSort over arbitrary records, instrumented so the UI can
 * compare their empirical behaviour (comparisons, swaps/merges, wall-clock).
 *
 * Both take a key extractor so the same code sorts daily schedules by departure
 * time or by fuel efficiency.
 *
 *   MergeSort — stable, guaranteed O(n log n), needs O(n) auxiliary memory.
 *   QuickSort — in-place O(log n) stack memory, average O(n log n) but O(n^2)
 *               worst case; a median-of-three pivot mitigates the worst case on
 *               already-sorted input.
 */
final class Sorter
{
    public int $comparisons = 0;
    public int $operations  = 0; // swaps (quick) or merge writes (merge)

    /** @param callable(mixed):(int|float) $key */
    public function quickSort(array $items, callable $key): array
    {
        $this->reset();
        $values = array_values($items);
        $this->quick($values, 0, count($values) - 1, $key);
        return $values;
    }

    /** @param callable(mixed):(int|float) $key */
    public function mergeSort(array $items, callable $key): array
    {
        $this->reset();
        return $this->merge(array_values($items), $key);
    }

    /* ------------------------------ QuickSort ----------------------------- */

    private function quick(array &$a, int $lo, int $hi, callable $key): void
    {
        if ($lo >= $hi) {
            return;
        }
        $p = $this->partition($a, $lo, $hi, $key);
        $this->quick($a, $lo, $p - 1, $key);
        $this->quick($a, $p + 1, $hi, $key);
    }

    private function partition(array &$a, int $lo, int $hi, callable $key): int
    {
        $this->medianOfThree($a, $lo, $hi, $key); // pivot → a[hi]
        $pivot = $key($a[$hi]);
        $i = $lo - 1;
        for ($j = $lo; $j < $hi; $j++) {
            $this->comparisons++;
            if ($key($a[$j]) <= $pivot) {
                $i++;
                $this->swap($a, $i, $j);
            }
        }
        $this->swap($a, $i + 1, $hi);
        return $i + 1;
    }

    private function medianOfThree(array &$a, int $lo, int $hi, callable $key): void
    {
        $mid = intdiv($lo + $hi, 2);
        $this->comparisons += 3;
        if ($key($a[$mid]) < $key($a[$lo]))  { $this->swap($a, $lo, $mid); }
        if ($key($a[$hi])  < $key($a[$lo]))  { $this->swap($a, $lo, $hi);  }
        if ($key($a[$hi])  < $key($a[$mid])) { $this->swap($a, $mid, $hi); }
        $this->swap($a, $mid, $hi); // place median at the high end as pivot
    }

    private function swap(array &$a, int $i, int $j): void
    {
        if ($i !== $j) {
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
            $this->operations++;
        }
    }

    /* ------------------------------ MergeSort ----------------------------- */

    private function merge(array $a, callable $key): array
    {
        $n = count($a);
        if ($n <= 1) {
            return $a;
        }
        $mid   = intdiv($n, 2);
        $left  = $this->merge(array_slice($a, 0, $mid), $key);
        $right = $this->merge(array_slice($a, $mid), $key);

        $merged = [];
        $i = $j = 0;
        while ($i < count($left) && $j < count($right)) {
            $this->comparisons++;
            if ($key($left[$i]) <= $key($right[$j])) {   // <= keeps it stable
                $merged[] = $left[$i++];
            } else {
                $merged[] = $right[$j++];
            }
            $this->operations++;
        }
        while ($i < count($left))  { $merged[] = $left[$i++];  $this->operations++; }
        while ($j < count($right)) { $merged[] = $right[$j++]; $this->operations++; }

        return $merged;
    }

    private function reset(): void
    {
        $this->comparisons = 0;
        $this->operations  = 0;
    }
}
