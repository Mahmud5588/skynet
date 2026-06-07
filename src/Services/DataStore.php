<?php

declare(strict_types=1);

namespace SkyNet\Services;

use SkyNet\DataStructures\Graph;
use SkyNet\DataStructures\HashTable;
use SkyNet\DataStructures\AVLTree;
use SkyNet\Models\Airport;
use SkyNet\Models\Flight;
use SkyNet\Models\Passenger;

/**
 * Central data provider and structure factory.
 *
 * Acts as the single source of truth for airports, flights and passengers, and
 * builds the read-mostly data structures (Graph, AVL price index, PNR hash
 * table) on demand. Implemented as a singleton so every service shares the same
 * dataset within a request.
 *
 * The dataset is loaded from the curated CSVs in /data, which `data/build.php`
 * derives from the real OpenFlights airport + route dumps (the open source
 * behind the Kaggle aviation datasets). Run `php data/build.php` to regenerate.
 */
final class DataStore
{
    private const DATA_DIR = __DIR__ . '/../../data';

    private static ?self $instance = null;

    /** @var array<string, Airport> */
    private array $airports = [];
    /** @var array<int, Flight> */
    private array $flights = [];
    /** @var array<int, Passenger> */
    private array $passengers = [];

    private function __construct()
    {
        $this->seedAirports();
        $this->seedFlights();
        $this->seedPassengers();
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /* ------------------------------ accessors ----------------------------- */

    /** @return array<string, Airport> */
    public function airports(): array
    {
        return $this->airports;
    }

    public function airport(string $code): ?Airport
    {
        return $this->airports[$code] ?? null;
    }

    /** @return array<int, Flight> */
    public function flights(): array
    {
        return $this->flights;
    }

    /** @return array<int, Passenger> */
    public function passengers(): array
    {
        return $this->passengers;
    }

    /* ---------------------------- structure factory ----------------------- */

    /**
     * Builds the flight-network graph. The weight metric is selectable so the
     * same topology can be optimised for cost, distance or time.
     */
    public function buildGraph(string $metric = 'cost'): Graph
    {
        $graph = new Graph(directed: false);
        foreach ($this->airports as $code => $_) {
            $graph->addVertex($code);
        }
        foreach ($this->flights as $f) {
            $weight = match ($metric) {
                'distance' => (float) $f->distanceKm,
                'time'     => (float) $f->durationMin,
                default    => $f->cost,
            };
            $graph->addEdge($f->from, $f->to, $weight);
        }
        return $graph;
    }

    /** PNR → Passenger hash table for O(1) security lookups. */
    public function buildPnrIndex(): HashTable
    {
        $table = new HashTable(32);
        foreach ($this->passengers as $p) {
            $table->put($p->pnr, $p);
        }
        return $table;
    }

    /** AVL tree keyed by flight price for logarithmic range queries. */
    public function buildPriceIndex(): AVLTree
    {
        $tree = new AVLTree();
        foreach ($this->flights as $f) {
            $tree->insert($f->cost, $f);
        }
        return $tree;
    }

    /* ------------------------------- seeding ------------------------------ */

    private function seedAirports(): void
    {
        // airports.csv: code, city, country, lat, lon
        foreach ($this->readCsv('airports.csv') as $r) {
            $this->airports[$r[0]] = new Airport($r[0], $r[1], $r[2], (float) $r[3], (float) $r[4]);
        }
    }

    private function seedFlights(): void
    {
        // flights.csv: number, from, to, cost, distance_km, duration_min, departure, fuel
        foreach ($this->readCsv('flights.csv') as $r) {
            $this->flights[] = new Flight(
                $r[0], $r[1], $r[2], (float) $r[3], (int) $r[4], (int) $r[5], $r[6], (float) $r[7]
            );
        }
    }

    private function seedPassengers(): void
    {
        // passengers.csv: pnr, name, tier, flight, seat
        foreach ($this->readCsv('passengers.csv') as $r) {
            $this->passengers[] = new Passenger($r[0], $r[1], $r[2], $r[3], $r[4]);
        }
    }

    /**
     * Streams the data rows of a curated CSV (skipping the header line).
     *
     * @return iterable<int, array<int, string>>
     */
    private function readCsv(string $file): iterable
    {
        $path = self::DATA_DIR . '/' . $file;
        $fh = fopen($path, 'r');
        if ($fh === false) {
            throw new \RuntimeException(
                "Missing data file: $file. Run `php data/build.php` to generate the dataset."
            );
        }
        fgetcsv($fh); // discard header
        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if ($row !== [null]) { // skip blank trailing line
                yield $row;
            }
        }
        fclose($fh);
    }
}
