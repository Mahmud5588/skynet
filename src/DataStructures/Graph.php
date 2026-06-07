<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

/**
 * Weighted, optionally-directed Graph backed by an Adjacency List.
 *
 * Vertices are airport IATA codes (e.g. "TAS"); edges are direct flights whose
 * weight can represent cost, distance or time. An adjacency list is chosen over
 * a matrix because the flight network is sparse — most airport pairs have no
 * direct flight — giving O(V + E) space instead of O(V^2).
 *
 * ADT operations:
 *   addVertex(v)            — O(1)
 *   addEdge(u, v, w)        — O(1)
 *   neighbours(v)           — O(deg v)
 *   vertices()/edges()      — O(V) / O(E)
 *
 * The adjacency list is private; clients explore the graph only through the
 * accessor methods, never by touching the raw structure.
 */
final class Graph
{
    /**
     * adjacency[from][to] = weight
     * @var array<string, array<string, float>>
     */
    private array $adjacency = [];

    public function __construct(private readonly bool $directed = false)
    {
    }

    public function addVertex(string $vertex): void
    {
        $this->adjacency[$vertex] ??= [];
    }

    /**
     * Adds a weighted edge. For an undirected graph the reverse edge is added
     * automatically. The cheaper weight wins if the edge already exists.
     */
    public function addEdge(string $from, string $to, float $weight): void
    {
        $this->addVertex($from);
        $this->addVertex($to);

        $this->adjacency[$from][$to] = isset($this->adjacency[$from][$to])
            ? min($this->adjacency[$from][$to], $weight)
            : $weight;

        if (!$this->directed) {
            $this->adjacency[$to][$from] = $this->adjacency[$from][$to];
        }
    }

    public function hasVertex(string $vertex): bool
    {
        return isset($this->adjacency[$vertex]);
    }

    /**
     * @return array<string, float> map of neighbour => edge weight
     */
    public function neighbours(string $vertex): array
    {
        return $this->adjacency[$vertex] ?? [];
    }

    /** @return array<int, string> */
    public function vertices(): array
    {
        return array_keys($this->adjacency);
    }

    public function vertexCount(): int
    {
        return count($this->adjacency);
    }

    /**
     * Returns every edge exactly once (deduplicated for undirected graphs).
     * @return array<int, array{from:string,to:string,weight:float}>
     */
    public function edges(): array
    {
        $edges = [];
        $seen  = [];
        foreach ($this->adjacency as $from => $row) {
            foreach ($row as $to => $weight) {
                $key = $this->directed ? "$from>$to" : implode('|', [min($from, $to), max($from, $to)]);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $edges[] = ['from' => $from, 'to' => $to, 'weight' => $weight];
            }
        }
        return $edges;
    }

    public function isEmpty(): bool
    {
        return $this->adjacency === [];
    }
}
