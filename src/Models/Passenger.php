<?php

declare(strict_types=1);

namespace SkyNet\Models;

/** A passenger profile keyed by PNR. */
final class Passenger
{
    /** Ticket tiers mapped to heap priority — higher number is served sooner. */
    public const TIERS = [
        'Platinum' => 4,
        'Gold'     => 3,
        'Silver'   => 2,
        'Economy'  => 1,
    ];

    public function __construct(
        public readonly string $pnr,
        public readonly string $name,
        public readonly string $tier,
        public readonly string $flightNumber,
        public readonly string $seat,
    ) {
    }

    public function priority(): int
    {
        return self::TIERS[$this->tier] ?? 1;
    }
}
