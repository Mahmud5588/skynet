<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\Algorithms\Backtracker;
use SkyNet\Algorithms\Dijkstra;

/**
 * Phase 5 — Contingency planning.
 *
 * When airports close, enumerates all alternative routes that avoid the blocked
 * nodes via recursive backtracking, and contrasts them with the single optimal
 * route Dijkstra would pick on the reduced network.
 */
final class ContingencyService
{
    private DataStore $store;

    public function __construct()
    {
        $this->store = DataStore::instance();
    }

    /**
     * @param array<int,string> $blocked
     * @return array{routes:array, explored:int, optimal:array}
     */
    public function reroute(string $from, string $to, array $blocked, string $metric = 'cost'): array
    {
        $graph  = $this->store->buildGraph($metric);
        $result = (new Backtracker())->findAllRoutes($graph, $from, $to, $blocked);

        // For comparison, find the single optimal path on a graph with the
        // blocked hubs removed, so staff see "best alternative" vs "all options".
        $reduced = $this->store->buildGraph($metric);
        $optimal = (new Dijkstra())->shortestPath($this->withoutBlocked($reduced, $blocked), $from, $to);

        return [
            'routes'   => $result['routes'],
            'explored' => $result['explored'],
            'optimal'  => $optimal,
        ];
    }

    /**
     * Returns a copy of the graph logic with blocked airports made unreachable.
     * Since Graph has no remove operation, we model closure by routing around
     * them in the Backtracker (it prunes blocked nodes) and, for Dijkstra, by
     * building a graph that simply skips edges touching blocked airports.
     */
    private function withoutBlocked(\SkyNet\DataStructures\Graph $original, array $blocked): \SkyNet\DataStructures\Graph
    {
        $blockedSet = array_fill_keys($blocked, true);
        $graph = new \SkyNet\DataStructures\Graph(directed: false);
        foreach ($this->store->airports() as $code => $_) {
            if (!isset($blockedSet[$code])) {
                $graph->addVertex($code);
            }
        }
        foreach ($this->store->flights() as $f) {
            if (isset($blockedSet[$f->from]) || isset($blockedSet[$f->to])) {
                continue;
            }
            $graph->addEdge($f->from, $f->to, $f->cost);
        }
        return $graph;
    }
}
