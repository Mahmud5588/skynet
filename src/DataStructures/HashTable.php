<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

/**
 * Hash Table with separate chaining, mapping a Passenger Name Record (PNR) to a
 * passenger profile for near-instant O(1) average-case retrieval at security
 * checks.
 *
 * Collisions are resolved by chaining: each bucket holds a list of [key, value]
 * pairs. The table automatically doubles its bucket count and rehashes once the
 * load factor exceeds 0.75, keeping the average chain short.
 *
 * Complexity:  put/get/remove — O(1) average, O(n) worst case (all keys collide).
 * Trade-off:   buckets consume memory even when empty; this is the classic
 *              space-for-time bargain a hash table makes (M5).
 */
final class HashTable
{
    /** @var array<int, array<int, array{0:string,1:mixed}>> */
    private array $buckets;
    private int $capacity;
    private int $count = 0;
    private const LOAD_FACTOR = 0.75;

    public function __construct(int $capacity = 16)
    {
        $this->capacity = max(4, $capacity);
        $this->buckets  = array_fill(0, $this->capacity, []);
    }

    public function put(string $key, mixed $value): void
    {
        $index = $this->indexFor($key);
        foreach ($this->buckets[$index] as &$pair) {
            if ($pair[0] === $key) {       // update existing key
                $pair[1] = $value;
                return;
            }
        }
        unset($pair);
        $this->buckets[$index][] = [$key, $value];
        $this->count++;

        if ($this->count / $this->capacity > self::LOAD_FACTOR) {
            $this->resize($this->capacity * 2);
        }
    }

    public function get(string $key): mixed
    {
        foreach ($this->buckets[$this->indexFor($key)] as $pair) {
            if ($pair[0] === $key) {
                return $pair[1];
            }
        }
        return null;
    }

    public function has(string $key): bool
    {
        foreach ($this->buckets[$this->indexFor($key)] as $pair) {
            if ($pair[0] === $key) {
                return true;
            }
        }
        return false;
    }

    public function remove(string $key): bool
    {
        $index = $this->indexFor($key);
        foreach ($this->buckets[$index] as $i => $pair) {
            if ($pair[0] === $key) {
                array_splice($this->buckets[$index], $i, 1);
                $this->count--;
                return true;
            }
        }
        return false;
    }

    public function size(): int
    {
        return $this->count;
    }

    /** Current load factor — exposed for the diagnostics panel in the UI. */
    public function loadFactor(): float
    {
        return $this->count / $this->capacity;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    /** @return array<int, mixed> all stored values */
    public function values(): array
    {
        $out = [];
        foreach ($this->buckets as $bucket) {
            foreach ($bucket as $pair) {
                $out[] = $pair[1];
            }
        }
        return $out;
    }

    /* ----------------------------- internals ----------------------------- */

    /**
     * Polynomial rolling hash (the "djb2" family) folded into the bucket range.
     * Deterministic and well-distributed for short alphanumeric keys like PNRs.
     */
    private function indexFor(string $key): int
    {
        $hash = 5381;
        $len  = strlen($key);
        for ($i = 0; $i < $len; $i++) {
            $hash = (($hash << 5) + $hash + ord($key[$i])) & 0x7FFFFFFF;
        }
        return $hash % $this->capacity;
    }

    private function resize(int $newCapacity): void
    {
        $old = $this->buckets;
        $this->capacity = $newCapacity;
        $this->buckets  = array_fill(0, $newCapacity, []);
        $this->count    = 0;
        foreach ($old as $bucket) {
            foreach ($bucket as $pair) {
                $this->put($pair[0], $pair[1]);
            }
        }
    }
}
