<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

use SkyNet\DataStructures\Graph;
use SkyNet\DataStructures\UnionFind;

/**
 * Kruskal's Minimum Spanning Tree algorithm.
 *
 * Builds the cheapest backup communication network that still links every
 * airport, by repeatedly taking the globally cheapest remaining edge that does
 * not close a cycle. Cycle detection uses Union-Find.
 *
 * Strategy:  sort all E edges by weight, then scan them once.
 * Complexity: O(E log E) dominated by the sort; Union-Find adds only O(E·α(V)).
 */
final class Kruskal
{
    /**
     * @return array{edges: array<int,array{from:string,to:string,weight:float}>, totalCost: float, connected: bool}
     */
    public function minimumSpanningTree(Graph $graph): array
    {
        $vertices = $graph->vertices();
        $edges    = $graph->edges();

        // Sort edges ascending by weight (the greedy choice).
        usort($edges, static fn ($a, $b) => $a['weight'] <=> $b['weight']);

        $uf       = new UnionFind($vertices);
        $mstEdges = [];
        $total    = 0.0;

        foreach ($edges as $edge) {
            // Accept the edge only if its endpoints are in different components.
            if ($uf->union($edge['from'], $edge['to'])) {
                $mstEdges[] = $edge;
                $total     += $edge['weight'];
                if (count($mstEdges) === count($vertices) - 1) {
                    break; // a spanning tree of V vertices has exactly V-1 edges
                }
            }
        }

        $connected = count($mstEdges) === max(0, count($vertices) - 1);

        return ['edges' => $mstEdges, 'totalCost' => $total, 'connected' => $connected];
    }
}
