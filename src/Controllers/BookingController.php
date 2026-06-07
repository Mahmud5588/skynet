<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\BookingService;

final class BookingController
{
    private BookingService $bookings;

    public function __construct()
    {
        $this->bookings = new BookingService();
    }

    public function index(Request $request): string
    {
        return $this->view();
    }

    public function lookup(Request $request): string
    {
        $pnr = (string) $request->input('pnr', '');
        $error = null;
        $passenger = null;
        if ($pnr === '') {
            $error = 'Enter a PNR to perform a lookup.';
        } else {
            $passenger = $this->bookings->findByPnr($pnr);
            if ($passenger === null) {
                $error = "No passenger found for PNR “{$pnr}”.";
            }
        }
        return $this->view(['passenger' => $passenger, 'lookupError' => $error, 'pnrInput' => $pnr]);
    }

    public function priceRange(Request $request): string
    {
        $low  = (float) $request->input('low', '0');
        $high = (float) $request->input('high', '0');
        $flights = $this->bookings->flightsInPriceRange($low, $high);
        return $this->view(['rangeResults' => $flights, 'range' => compact('low', 'high')]);
    }

    private function view(array $extra = []): string
    {
        return (new View())->render('bookings', array_merge([
            'title'     => 'SkyNet — Bookings & Search',
            'pnrStats'  => $this->bookings->pnrIndexStats(),
            'treeHeight'=> $this->bookings->priceTreeHeight(),
        ], $extra), 'bookings');
    }
}
