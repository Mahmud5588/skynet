<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\Models\Passenger;
use SkyNet\Models\Flight;

/**
 * Phase 3 — High-speed search & retrieval.
 *
 * Wraps the PNR hash table (O(1) security lookup) and the AVL price index
 * (O(log n + k) range queries). Both indexes are rebuilt per request from the
 * authoritative DataStore — cheap here, and it keeps the read path stateless.
 */
final class BookingService
{
    private DataStore $store;

    public function __construct()
    {
        $this->store = DataStore::instance();
    }

    /** Near-instant lookup of a passenger by PNR. */
    public function findByPnr(string $pnr): ?Passenger
    {
        $value = $this->store->buildPnrIndex()->get(strtoupper(trim($pnr)));
        return $value instanceof Passenger ? $value : null;
    }

    /**
     * Diagnostics for the hash-table panel (size, capacity, load factor).
     * @return array{size:int, capacity:int, loadFactor:float}
     */
    public function pnrIndexStats(): array
    {
        $t = $this->store->buildPnrIndex();
        return [
            'size'       => $t->size(),
            'capacity'   => $t->capacity(),
            'loadFactor' => round($t->loadFactor(), 3),
        ];
    }

    /**
     * All flights whose price falls within [$low, $high], ascending by price.
     * @return array<int, Flight>
     */
    public function flightsInPriceRange(float $low, float $high): array
    {
        if ($low > $high) {
            [$low, $high] = [$high, $low];
        }
        $rows = $this->store->buildPriceIndex()->rangeQuery($low, $high);
        return array_map(static fn ($r) => $r['payload'], $rows);
    }

    public function priceTreeHeight(): int
    {
        return $this->store->buildPriceIndex()->height();
    }
}
