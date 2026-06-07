<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

use SkyNet\DataStructures\Graph;

/**
 * Prim's Minimum Spanning Tree algorithm.
 *
 * Grows a single tree outward from a start vertex, each step adding the
 * cheapest edge that connects a tree vertex to a non-tree vertex. Provided so
 * the UI can show that two different strategies (Kruskal's global edge sort vs.
 * Prim's local frontier growth) yield the same minimum total cost (D1).
 *
 * Implemented here with a binary min-heap of candidate edges → O(E log V).
 */
final class Prim
{
    /**
     * @return array{edges: array<int,array{from:string,to:string,weight:float}>, totalCost: float, connected: bool}
     */
    public function minimumSpanningTree(Graph $graph): array
    {
        $vertices = $graph->vertices();
        if ($vertices === []) {
            return ['edges' => [], 'totalCost' => 0.0, 'connected' => true];
        }

        $start    = $vertices[0];
        $inTree   = [$start => true];
        $mstEdges = [];
        $total    = 0.0;

        // Heap entries: [weight, from, to].
        $heap = [];
        foreach ($graph->neighbours($start) as $to => $w) {
            $this->insert($heap, [$w, $start, $to]);
        }

        while ($heap !== [] && count($inTree) < count($vertices)) {
            [$w, $from, $to] = $this->extractMin($heap);
            if (isset($inTree[$to])) {
                continue; // would create a cycle
            }
            $inTree[$to] = true;
            $mstEdges[]  = ['from' => $from, 'to' => $to, 'weight' => $w];
            $total      += $w;

            foreach ($graph->neighbours($to) as $next => $nw) {
                if (!isset($inTree[$next])) {
                    $this->insert($heap, [$nw, $to, $next]);
                }
            }
        }

        return [
            'edges'     => $mstEdges,
            'totalCost' => $total,
            'connected' => count($inTree) === count($vertices),
        ];
    }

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
