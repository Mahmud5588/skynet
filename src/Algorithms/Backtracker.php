<?php

declare(strict_types=1);

namespace SkyNet\Algorithms;

use SkyNet\DataStructures\Graph;

final class Backtracker
{
    private array $solutions = [];
    private array $blocked = [];
    private int $maxDepth;
    private int $maxResults;
    private int $exploreBudget;
    private int $nodesExplored = 0;
    private bool $truncated = false;

    /**
     * Enumerates simple paths from source to target avoiding blocked nodes.
     *
     * On a dense network the number of simple paths is astronomical, so the
     * search is bounded two ways: it stops once `maxResults` routes are found
     * and once `exploreBudget` nodes have been visited. `truncated` reports
     * whether either cap cut the search short.
     */
    public function findAllRoutes(
        Graph $graph,
        string $source,
        string $target,
        array $blocked = [],
        int $maxDepth = 6,
        int $maxResults = 25,
        int $exploreBudget = 200000
    ): array {
        $this->solutions     = [];
        $this->blocked       = array_fill_keys($blocked, true);
        $this->maxDepth      = $maxDepth;
        $this->maxResults    = $maxResults;
        $this->exploreBudget = $exploreBudget;
        $this->nodesExplored = 0;
        $this->truncated     = false;

        if (isset($this->blocked[$source]) || isset($this->blocked[$target])
            || !$graph->hasVertex($source) || !$graph->hasVertex($target)) {
            return ['routes' => [], 'explored' => 0, 'truncated' => false];
        }

        $this->explore($graph, $source, $target, [$source], [$source => true], 0.0);

        usort($this->solutions, static fn ($a, $b) => $a['cost'] <=> $b['cost']);
        return [
            'routes'    => $this->solutions,
            'explored'  => $this->nodesExplored,
            'truncated' => $this->truncated,
        ];
    }

    private function explore(Graph $graph, string $current, string $target, array $path, array $visited, float $cost): void
    {
        // Stop once we have enough routes or have spent the exploration budget.
        if (count($this->solutions) >= $this->maxResults
            || $this->nodesExplored >= $this->exploreBudget) {
            $this->truncated = true;
            return;
        }
        $this->nodesExplored++;
        if ($current === $target) { $this->solutions[] = ['path' => $path, 'cost' => $cost]; return; }
        if (count($path) > $this->maxDepth) { return; }
        foreach ($graph->neighbours($current) as $next => $weight) {
            if (isset($visited[$next]) || isset($this->blocked[$next])) { continue; }
            // Choose
            $path[]          = $next;
            $visited[$next]  = true;
            // Explore
            $this->explore($graph, $next, $target, $path, $visited, $cost + $weight);
            // Un-choose (backtrack)
            array_pop($path);
            unset($visited[$next]);
        }
    }
}
