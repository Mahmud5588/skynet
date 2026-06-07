<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

use RuntimeException;

/**
 * Binary Max-Heap used as a Priority Queue.
 *
 * SkyNet ranks check-in passengers by ticket tier (Platinum > Gold > Silver >
 * Economy) rather than by arrival time, so the highest-priority passenger is
 * always served next regardless of when they queued.
 *
 * The heap is stored in a flat array with the implicit-tree convention:
 *   - parent(i)      = (i - 1) >> 1
 *   - leftChild(i)   = 2i + 1
 *   - rightChild(i)  = 2i + 2
 *
 * Each entry is [priority, insertionSeq, payload]. The insertion sequence is a
 * tie-breaker so that two passengers of equal tier are served in arrival order
 * (a deterministic, documented resolution of "priority collisions").
 *
 * Complexity:  insert O(log n) · extractMax O(log n) · peek O(1) · build O(n)
 */
final class MaxHeap
{
    /** @var array<int, array{0:int,1:int,2:mixed}> */
    private array $heap = [];
    private int $sequence = 0;

    /** Inserts a payload with the given integer priority (higher = served first). */
    public function insert(int $priority, mixed $payload): void
    {
        $this->heap[] = [$priority, $this->sequence++, $payload];
        $this->siftUp(count($this->heap) - 1);
    }

    /**
     * Removes and returns the highest-priority payload.
     * @throws RuntimeException when the heap is empty.
     */
    public function extractMax(): mixed
    {
        if ($this->isEmpty()) {
            throw new RuntimeException('Priority queue is empty: no passengers to serve.');
        }
        $top  = $this->heap[0];
        $last = array_pop($this->heap);
        if (!$this->isEmpty()) {
            $this->heap[0] = $last;
            $this->siftDown(0);
        }
        return $top[2];
    }

    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            throw new RuntimeException('Priority queue is empty.');
        }
        return $this->heap[0][2];
    }

    public function isEmpty(): bool
    {
        return $this->heap === [];
    }

    public function size(): int
    {
        return count($this->heap);
    }

    /**
     * Returns payloads in priority order without mutating the heap. Used purely
     * for display; runs in O(n log n) by draining a clone.
     *
     * @return array<int, mixed>
     */
    public function toArray(): array
    {
        $clone = clone $this;
        $out   = [];
        while (!$clone->isEmpty()) {
            $out[] = $clone->extractMax();
        }
        return $out;
    }

    /* ----------------------------- internals ----------------------------- */

    /** Restores the heap property upwards after an insertion. */
    private function siftUp(int $i): void
    {
        while ($i > 0) {
            $parent = ($i - 1) >> 1;
            if ($this->compare($i, $parent) <= 0) {
                break;
            }
            $this->swap($i, $parent);
            $i = $parent;
        }
    }

    /** Restores the heap property downwards after a removal. */
    private function siftDown(int $i): void
    {
        $n = count($this->heap);
        while (true) {
            $largest = $i;
            $left    = 2 * $i + 1;
            $right   = 2 * $i + 2;

            if ($left < $n && $this->compare($left, $largest) > 0) {
                $largest = $left;
            }
            if ($right < $n && $this->compare($right, $largest) > 0) {
                $largest = $right;
            }
            if ($largest === $i) {
                break;
            }
            $this->swap($i, $largest);
            $i = $largest;
        }
    }

    /**
     * Orders by priority (descending). On equal priority the earlier insertion
     * sequence wins, which makes the queue stable — equal tiers keep FIFO order.
     */
    private function compare(int $a, int $b): int
    {
        if ($this->heap[$a][0] !== $this->heap[$b][0]) {
            return $this->heap[$a][0] <=> $this->heap[$b][0];
        }
        return $this->heap[$b][1] <=> $this->heap[$a][1];
    }

    private function swap(int $a, int $b): void
    {
        [$this->heap[$a], $this->heap[$b]] = [$this->heap[$b], $this->heap[$a]];
    }
}
