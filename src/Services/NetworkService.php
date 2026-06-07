<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\Algorithms\Dijkstra;
use SkyNet\Algorithms\Kruskal;
use SkyNet\Algorithms\Prim;

/**
 * Phase 1 — Global navigation & infrastructure.
 *
 * Encapsulates the flight-network graph and the graph algorithms. Controllers
 * ask high-level questions ("cheapest route TAS→JFK?") and never see the Graph,
 * heap, or Union-Find behind the answer.
 */
final class NetworkService
{
    private DataStore $store;

    public function __construct()
    {
        $this->store = DataStore::instance();
    }

    /**
     * Cheapest / shortest / fastest route between two airports.
     *
     * @return array{distance:float|null, path:array<int,string>, visitedOrder:array<int,string>, metric:string}
     */
    public function bestRoute(string $from, string $to, string $metric = 'cost'): array
    {
        $graph  = $this->store->buildGraph($metric);
        $result = (new Dijkstra())->shortestPath($graph, $from, $to);
        $result['metric'] = $metric;
        return $result;
    }

    /**
     * Minimum-cost backup network connecting all airports, computed by both
     * Kruskal and Prim so the UI can show they agree on total cost.
     *
     * @return array{kruskal:array, prim:array}
     */
    public function backupNetwork(string $metric = 'cost'): array
    {
        $graph = $this->store->buildGraph($metric);
        return [
            'kruskal' => (new Kruskal())->minimumSpanningTree($graph),
            'prim'    => (new Prim())->minimumSpanningTree($graph),
        ];
    }
}
