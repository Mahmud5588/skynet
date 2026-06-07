<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\Algorithms\Sorter;
use SkyNet\Algorithms\KMP;
use SkyNet\Models\Flight;

/**
 * Phase 4 — Data analytics & string processing.
 *
 * Sorts daily schedules with both QuickSort and MergeSort (reporting their
 * instrumentation side by side) and searches passenger manifests with KMP.
 */
final class AnalyticsService
{
    private DataStore $store;

    public function __construct()
    {
        $this->store = DataStore::instance();
    }

    /**
     * Sorts the flight schedule by the given field with both algorithms and
     * returns the sorted list plus a head-to-head metrics comparison.
     *
     * @return array{sorted:array<int,Flight>, comparison:array<string,array>}
     */
    public function sortSchedule(string $field): array
    {
        $flights = $this->store->flights();
        $key = match ($field) {
            'fuel'  => static fn (Flight $f) => -$f->fuelEfficiency, // best efficiency first
            'cost'  => static fn (Flight $f) => $f->cost,
            default => static fn (Flight $f) => $f->departureMinutes(),
        };

        $quick = new Sorter();
        $start = hrtime(true);
        $quickSorted = $quick->quickSort($flights, $key);
        $quickNs = hrtime(true) - $start;

        $merge = new Sorter();
        $start = hrtime(true);
        $mergeSorted = $merge->mergeSort($flights, $key);
        $mergeNs = hrtime(true) - $start;

        return [
            'sorted'     => $mergeSorted, // stable result for display
            'field'      => $field,
            'comparison' => [
                'QuickSort' => [
                    'comparisons' => $quick->comparisons,
                    'operations'  => $quick->operations,
                    'micros'      => round($quickNs / 1000, 2),
                    'note'        => 'In-place, O(log n) stack memory; average O(n log n).',
                ],
                'MergeSort' => [
                    'comparisons' => $merge->comparisons,
                    'operations'  => $merge->operations,
                    'micros'      => round($mergeNs / 1000, 2),
                    'note'        => 'Stable, O(n) auxiliary memory; guaranteed O(n log n).',
                ],
            ],
        ];
    }

    /**
     * Searches the combined passenger manifest for a name pattern using KMP.
     *
     * @return array{matches:array<int,array{name:string,pnr:string,offset:int}>, comparisons:int, manifestLength:int}
     */
    public function searchManifest(string $pattern): array
    {
        $passengers = $this->store->passengers();

        // Build one long manifest string and remember where each name starts.
        $manifest = '';
        $offsets  = []; // offset => passenger
        foreach ($passengers as $p) {
            $offsets[strlen($manifest)] = $p;
            $manifest .= $p->name . ' | ';
        }

        $kmp  = new KMP();
        $hits = $kmp->search($manifest, $pattern);

        $matches = [];
        foreach ($hits as $offset) {
            $owner = $this->ownerAt($offsets, $offset);
            if ($owner !== null) {
                $matches[$owner->pnr] = [
                    'name'   => $owner->name,
                    'pnr'    => $owner->pnr,
                    'offset' => $offset,
                ];
            }
        }

        return [
            'matches'        => array_values($matches),
            'comparisons'    => $kmp->comparisons,
            'manifestLength' => strlen($manifest),
        ];
    }

    /** @param array<int,\SkyNet\Models\Passenger> $offsets */
    private function ownerAt(array $offsets, int $offset): ?\SkyNet\Models\Passenger
    {
        $owner = null;
        foreach ($offsets as $start => $passenger) {
            if ($start <= $offset) {
                $owner = $passenger;
            } else {
                break;
            }
        }
        return $owner;
    }
}
