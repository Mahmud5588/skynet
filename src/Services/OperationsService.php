<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\Core\Session;
use SkyNet\DataStructures\MaxHeap;
use SkyNet\DataStructures\LinkedQueue;
use SkyNet\DataStructures\ArrayStack;
use SkyNet\Models\Passenger;

/**
 * Phase 2 — Passenger priority, boarding & cargo logistics.
 *
 * Owns three stateful structures whose contents persist between requests via
 * the session:
 *   - MaxHeap     : priority check-in queue (served by ticket tier)
 *   - LinkedQueue : boarding gate (FIFO)
 *   - ArrayStack  : cargo hold (LIFO)
 *
 * The structures are serialized into the session so the UI behaves like a live
 * terminal across page loads. Callers interact only through this service.
 */
final class OperationsService
{
    private const K_HEAP  = 'ops.checkin';
    private const K_QUEUE = 'ops.boarding';
    private const K_STACK = 'ops.cargo';

    /* ----------------------------- Check-in (heap) ------------------------ */

    public function addCheckIn(Passenger $p): void
    {
        $heap = $this->heap();
        $heap->insert($p->priority(), $p);
        Session::put(self::K_HEAP, $heap);
    }

    /** Serves (extracts) the highest-priority passenger. */
    public function serveCheckIn(): ?Passenger
    {
        $heap = $this->heap();
        if ($heap->isEmpty()) {
            return null;
        }
        $served = $heap->extractMax();
        Session::put(self::K_HEAP, $heap);
        return $served;
    }

    /** @return array<int, Passenger> in service order */
    public function checkInSnapshot(): array
    {
        return $this->heap()->toArray();
    }

    /* ---------------------------- Boarding (queue) ------------------------ */

    public function addBoarding(Passenger $p): void
    {
        $queue = $this->queue();
        $queue->enqueue($p);
        Session::put(self::K_QUEUE, $queue);
    }

    public function nextBoarding(): ?Passenger
    {
        $queue = $this->queue();
        if ($queue->isEmpty()) {
            return null;
        }
        $next = $queue->dequeue();
        Session::put(self::K_QUEUE, $queue);
        return $next;
    }

    /** @return array<int, Passenger> front first */
    public function boardingSnapshot(): array
    {
        return $this->queue()->toArray();
    }

    /* ------------------------------ Cargo (stack) ------------------------- */

    public function loadCargo(string $container): void
    {
        $stack = $this->stack();
        $stack->push($container);
        Session::put(self::K_STACK, $stack);
    }

    public function unloadCargo(): ?string
    {
        $stack = $this->stack();
        if ($stack->isEmpty()) {
            return null;
        }
        $top = $stack->pop();
        Session::put(self::K_STACK, $stack);
        return $top;
    }

    /** @return array<int, string> top first */
    public function cargoSnapshot(): array
    {
        return $this->stack()->toArray();
    }

    /* -------------------------------- reset ------------------------------- */

    public function reset(): void
    {
        Session::forget(self::K_HEAP);
        Session::forget(self::K_QUEUE);
        Session::forget(self::K_STACK);
    }

    /* ------------------------------ hydration ----------------------------- */

    private function heap(): MaxHeap
    {
        $h = Session::get(self::K_HEAP);
        return $h instanceof MaxHeap ? $h : new MaxHeap();
    }

    private function queue(): LinkedQueue
    {
        $q = Session::get(self::K_QUEUE);
        return $q instanceof LinkedQueue ? $q : new LinkedQueue();
    }

    private function stack(): ArrayStack
    {
        $s = Session::get(self::K_STACK);
        return $s instanceof ArrayStack ? $s : new ArrayStack();
    }
}
