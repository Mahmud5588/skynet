<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

use SkyNet\DataStructures\Graph;

/**
 * Dijkstra's single-source shortest-path algorithm.
 *
 * Finds the cheapest route between two airports over non-negative edge weights
 * (cost / distance / time). A binary min-heap of (tentative-distance, vertex)
 * pairs selects the next closest unsettled vertex, giving O((V + E) log V).
 *
 * Lazy deletion is used: instead of decreasing a key inside the heap (costly to
 * locate), an improved distance is pushed as a fresh entry and stale pops are
 * skipped via the `settled` set. Correctness is preserved because the first
 * time a vertex is popped it carries its final shortest distance.
 */
final class Dijkstra
{
    /**
     * @return array{distance: float|null, path: array<int,string>, visitedOrder: array<int,string>}
     */
    public function shortestPath(Graph $graph, string $source, string $target): array
    {
        if (!$graph->hasVertex($source) || !$graph->hasVertex($target)) {
            return ['distance' => null, 'path' => [], 'visitedOrder' => []];
        }

        $dist     = [];   // best known distance to each vertex
        $previous = [];   // predecessor on the best path (for reconstruction)
        $settled  = [];   // vertices whose shortest distance is finalised
        $visitedOrder = []; // the order vertices were settled — used for the visualisation

        foreach ($graph->vertices() as $v) {
            $dist[$v] = INF;
        }
        $dist[$source] = 0.0;

        // Min-heap entries: [distance, vertex]. Smallest distance pops first.
        $heap = [[0.0, $source]];

        while ($heap !== []) {
            [$d, $u] = $this->extractMin($heap);
            if (isset($settled[$u])) {
                continue; // stale entry — already finalised
            }
            $settled[$u] = true;
            $visitedOrder[] = $u;

            if ($u === $target) {
                break; // early exit once the target is settled
            }

            foreach ($graph->neighbours($u) as $v => $weight) {
                if (isset($settled[$v])) {
                    continue;
                }
                $candidate = $d + $weight;
                if ($candidate < $dist[$v]) {
                    $dist[$v]     = $candidate;
                    $previous[$v] = $u;
                    $this->insert($heap, [$candidate, $v]);
                }
            }
        }

        if (!isset($settled[$target]) || $dist[$target] === INF) {
            return ['distance' => null, 'path' => [], 'visitedOrder' => $visitedOrder];
        }

        return [
            'distance'     => $dist[$target],
            'path'         => $this->reconstruct($previous, $source, $target),
            'visitedOrder' => $visitedOrder,
        ];
    }

    /** @return array<int,string> */
    private function reconstruct(array $previous, string $source, string $target): array
    {
        $path = [];
        for ($at = $target; $at !== null; $at = $previous[$at] ?? null) {
            array_unshift($path, $at);
            if ($at === $source) {
                break;
            }
        }
        return $path;
    }

    /* ----- self-contained binary min-heap over [distance, vertex] pairs ----- */

    private function insert(array &$heap, array $entry): void
    {
        $heap[] = $entry;
        $i = count($heap) - 1;
        while ($i > 0) {
            $p = ($i - 1) >> 1;
            if ($heap[$p][0] <= $heap[$i][0]) {
                break;
            }
            [$heap[$p], $heap[$i]] = [$heap[$i], $heap[$p]];
            $i = $p;
        }
    }

    private function extractMin(array &$heap): array
    {
        $min  = $heap[0];
        $last = array_pop($heap);
        if ($heap !== []) {
            $heap[0] = $last;
            $n = count($heap);
            $i = 0;
            while (true) {
                $smallest = $i;
                $l = 2 * $i + 1;
                $r = 2 * $i + 2;
                if ($l < $n && $heap[$l][0] < $heap[$smallest][0]) {
                    $smallest = $l;
                }
                if ($r < $n && $heap[$r][0] < $heap[$smallest][0]) {
                    $smallest = $r;
                }
                if ($smallest === $i) {
                    break;
                }
                [$heap[$i], $heap[$smallest]] = [$heap[$smallest], $heap[$i]];
                $i = $smallest;
            }
        }
        return $min;
    }
}
