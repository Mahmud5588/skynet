<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

/**
 * Disjoint-Set (Union-Find) with path compression and union by rank.
 *
 * Kruskal's algorithm uses it to detect whether adding an edge would create a
 * cycle: two airports are already connected iff they share a set root. With
 * both optimisations, find/union run in near-constant amortised time
 * — O(alpha(n)), where alpha is the inverse Ackermann function.
 */
final class UnionFind
{
    /** @var array<string, string> */
    private array $parent = [];
    /** @var array<string, int> */
    private array $rank = [];

    /** @param array<int, string> $elements */
    public function __construct(array $elements)
    {
        foreach ($elements as $e) {
            $this->parent[$e] = $e;
            $this->rank[$e]   = 0;
        }
    }

    public function find(string $x): string
    {
        // Path compression: flatten the tree on the way to the root.
        if ($this->parent[$x] !== $x) {
            $this->parent[$x] = $this->find($this->parent[$x]);
        }
        return $this->parent[$x];
    }

    /** Merges the two sets; returns false if they were already joined. */
    public function union(string $a, string $b): bool
    {
        $ra = $this->find($a);
        $rb = $this->find($b);
        if ($ra === $rb) {
            return false;
        }
        // Union by rank: attach the shorter tree under the taller one.
        if ($this->rank[$ra] < $this->rank[$rb]) {
            [$ra, $rb] = [$rb, $ra];
        }
        $this->parent[$rb] = $ra;
        if ($this->rank[$ra] === $this->rank[$rb]) {
            $this->rank[$ra]++;
        }
        return true;
    }

    public function connected(string $a, string $b): bool
    {
        return $this->find($a) === $this->find($b);
    }
}
