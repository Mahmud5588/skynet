<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\DataStore;
use SkyNet\Services\NetworkService;

final class NetworkController
{
    private NetworkService $network;

    public function __construct()
    {
        $this->network = new NetworkService();
    }

    public function index(Request $request): string
    {
        return $this->view();
    }

    public function shortestPath(Request $request): string
    {
        $from   = strtoupper((string) $request->input('from', ''));
        $to     = strtoupper((string) $request->input('to', ''));
        $metric = (string) $request->input('metric', 'cost');

        $error = null;
        $route = null;
        if ($from === '' || $to === '') {
            $error = 'Please select both an origin and a destination airport.';
        } elseif ($from === $to) {
            $error = 'Origin and destination must be different airports.';
        } else {
            $route = $this->network->bestRoute($from, $to, $metric);
            if ($route['distance'] === null) {
                $error = "No route exists between {$from} and {$to} on the current network.";
            }
        }

        return $this->view(['route' => $route, 'routeError' => $error, 'sel' => compact('from', 'to', 'metric')]);
    }

    public function backupNetwork(Request $request): string
    {
        $metric = (string) $request->input('metric', 'cost');
        $mst = $this->network->backupNetwork($metric);
        return $this->view(['mst' => $mst, 'mstMetric' => $metric]);
    }

    private function view(array $extra = []): string
    {
        return (new View())->render('network', array_merge([
            'title'    => 'SkyNet — Global Navigation',
            'airports' => DataStore::instance()->airports(),
        ], $extra), 'network');
    }
}
