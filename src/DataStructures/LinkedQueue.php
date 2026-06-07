<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

use RuntimeException;

/**
 * Internal singly-linked node. Declared alongside the queue because it is an
 * implementation detail that no client should ever touch.
 *
 * @internal
 */
final class QueueNode
{
    public ?QueueNode $next = null;

    public function __construct(public mixed $value)
    {
    }
}

/**
 * Queue — First-In-First-Out (FIFO) abstract data type, implemented with a
 * singly-linked list so that both ends run in true O(1) (no array re-indexing).
 *
 * Used by SkyNet for the boarding gate: the first passenger to arrive at the
 * gate is the first to board.
 *
 * ADT operations:
 *   enqueue(item) : add item to the rear      — O(1)
 *   dequeue()     : remove item from the front — O(1)
 *   front()       : inspect the front item     — O(1)
 *   isEmpty()     : emptiness test             — O(1)
 *   size()        : element count              — O(1)
 *
 * A naive array-based queue costs O(n) per dequeue because every element shifts
 * down one index. The linked implementation keeps explicit head/tail pointers
 * to avoid that — a concrete illustration of why the choice of backing store
 * matters (M1).
 */
final class LinkedQueue
{
    private ?QueueNode $head = null;
    private ?QueueNode $tail = null;
    private int $count = 0;

    public function enqueue(mixed $item): void
    {
        $node = new QueueNode($item);
        if ($this->tail === null) {
            $this->head = $this->tail = $node;
        } else {
            $this->tail->next = $node;
            $this->tail = $node;
        }
        $this->count++;
    }

    public function dequeue(): mixed
    {
        if ($this->head === null) {
            throw new RuntimeException(
                'no passengers at the gate.'
            );
        }
        $node = $this->head; $this->head = $node->next;
        if ($this->head === null) { $this->tail = null; }
        $this->count--; return $node->value;
    }

    public function front(): mixed
    {
        if ($this->head === null) {
            throw new RuntimeException('Queue is empty.');
        }
        return $this->head->value;
    }

    public function isEmpty(): bool
    {
        return $this->count === 0;
    }

    public function size(): int
    {
        return $this->count;
    }

    /**
     * Read-only snapshot, front first.
     * @return array<int, mixed>
     */
    public function toArray(): array
    {
        $out = [];
        for ($n = $this->head; $n !== null; $n = $n->next) {
            $out[] = $n->value;
        }
        return $out;
    }
}
