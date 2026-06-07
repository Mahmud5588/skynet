<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\DataStore;
use SkyNet\Services\NetworkService;

/**
 * Renders the live flight network on a real world map (Leaflet + OpenStreetMap).
 *
 * Airports are plotted at their true coordinates and direct flights are drawn as
 * great-circle-ish links, giving a geographic view of the same graph the
 * Navigation module searches. Clicking two airports asks the server-side
 * Dijkstra (via NetworkService) for the optimal route and draws it on the map.
 */
final class MapController
{
    public function index(Request $request): string
    {
        $store    = DataStore::instance();
        $airports = $store->airports();
        $flights  = $store->flights();

        // Degree (number of incident flights) per airport, to size the markers.
        $degree = [];
        foreach ($flights as $f) {
            $degree[$f->from] = ($degree[$f->from] ?? 0) + 1;
            $degree[$f->to]   = ($degree[$f->to] ?? 0) + 1;
        }

        $nodes = [];
        foreach ($airports as $code => $a) {
            $nodes[$code] = [
                'c'   => $code,
                'n'   => $a->city . ($a->country !== '' ? ', ' . $a->country : ''),
                'lat' => $a->lat,
                'lon' => $a->lon,
                'd'   => $degree[$code] ?? 0,
            ];
        }

        // Routes as [from, to] code pairs; JS resolves coordinates from $nodes.
        $edges = [];
        foreach ($flights as $f) {
            $edges[] = [$f->from, $f->to];
        }

        return (new View())->render('map', [
            'title'    => 'SkyNet — Network Map',
            'nodesJson' => json_encode(array_values($nodes), JSON_THROW_ON_ERROR),
            'edgesJson' => json_encode($edges, JSON_THROW_ON_ERROR),
            'airportCount' => count($nodes),
            'flightCount'  => count($edges),
        ], 'map');
    }

    /**
     * JSON endpoint: Dijkstra route between two clicked airports.
     *
     * Returns {ok, path:[codes], distance, metric} or {ok:false, error}. The
     * actual pathfinding is the same hand-written Dijkstra the Navigation page
     * uses — the map is just another front end onto it.
     */
    public function routeJson(Request $request): string
    {
        header('Content-Type: application/json');

        $from   = strtoupper((string) $request->input('from', ''));
        $to     = strtoupper((string) $request->input('to', ''));
        $metric = (string) $request->input('metric', 'cost');
        if (!in_array($metric, ['cost', 'distance', 'time'], true)) {
            $metric = 'cost';
        }

        if ($from === '' || $to === '' || $from === $to) {
            return $this->json(['ok' => false, 'error' => 'Pick two different airports.']);
        }

        $route = (new NetworkService())->bestRoute($from, $to, $metric);
        if ($route['distance'] === null) {
            return $this->json(['ok' => false, 'error' => "No route between {$from} and {$to}."]);
        }

        return $this->json([
            'ok'       => true,
            'path'     => $route['path'],
            'distance' => $route['distance'],
            'metric'   => $metric,
            'settled'  => count($route['visitedOrder']),
        ]);
    }

    private function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }
}
