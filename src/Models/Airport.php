<?php

declare(strict_types=1);

namespace SkyNet\Models;

/** Immutable airport node in the flight network. */
final class Airport
{
    public function __construct(
        public readonly string $code,    // IATA code, e.g. "TAS"
        public readonly string $city,
        public readonly string $country,
        public readonly float  $lat = 0.0,  // WGS84 latitude  (for map plotting)
        public readonly float  $lon = 0.0,  // WGS84 longitude
    ) {
    }

    public function label(): string
    {
        return "{$this->city} ({$this->code})";
    }
}
