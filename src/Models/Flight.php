<?php

declare(strict_types=1);

namespace SkyNet\Models;

/** A scheduled direct flight (a weighted edge in the network). */
final class Flight
{
    public function __construct(
        public readonly string $number,
        public readonly string $from,
        public readonly string $to,
        public readonly float  $cost,            // USD
        public readonly int    $distanceKm,
        public readonly int    $durationMin,
        public readonly string $departure,       // "HH:MM"
        public readonly float  $fuelEfficiency,  // km per litre — higher is better
    ) {
    }

    /** Departure expressed as minutes past midnight (sort key). */
    public function departureMinutes(): int
    {
        [$h, $m] = array_map('intval', explode(':', $this->departure));
        return $h * 60 + $m;
    }
}
