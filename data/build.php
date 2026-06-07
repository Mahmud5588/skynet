<?php

declare(strict_types=1);

/**
 * SkyNet dataset builder.
 *
 * Turns the raw OpenFlights dumps (data/raw/airports.dat + routes.dat — the
 * open, canonical source that the Kaggle "Airline/Route Database" datasets are
 * copied from) into the curated CSVs the application actually loads:
 *
 *   data/airports.csv    code, city, country, lat, lon
 *   data/flights.csv     number, from, to, cost, distance_km, duration_min, departure, fuel
 *   data/passengers.csv  pnr, name, tier, flight, seat
 *
 * Why a build step instead of parsing 68k routes on every web request: the raw
 * files are big and dirty. We parse them once here, keep only the busiest
 * airports and the real routes between them, and derive the schedule fields the
 * route dump does not carry (cost, duration, fuel, departure time) from the
 * real great-circle distance between the real airport coordinates.
 *
 * Deterministic: a fixed RNG seed means re-running produces identical CSVs, so
 * the demo data is stable across machines.
 *
 *   Run:  php data/build.php [airportCount]   (default 300)
 */

const KMH          = 820.0;   // cruising speed used to derive flight duration
const TAXI_MIN     = 35;      // fixed taxi/climb/descent overhead, minutes
const COST_BASE    = 48.0;    // fixed ticket component, USD
const COST_PER_KM  = 0.083;   // marginal ticket cost, USD/km
const PAX_TOTAL    = 2400;    // synthesized passenger manifest size

$root      = dirname(__DIR__);
$rawDir    = __DIR__ . '/raw';
$topN      = isset($argv[1]) ? max(10, (int) $argv[1]) : 300;

mt_srand(20260603); // stable, reproducible synthesis

/* ----------------------------- 1. airports ---------------------------- */
// OpenFlights airports.dat columns: id,name,city,country,IATA,ICAO,lat,lon,...
$airports = []; // IATA => [code, city, country, lat, lon]
foreach (readCsv("$rawDir/airports.dat") as $r) {
    [$iata, $lat, $lon] = [$r[4] ?? '', $r[6] ?? '', $r[7] ?? ''];
    if (!preg_match('/^[A-Z]{3}$/', $iata)) {
        continue; // skip \N / blank / non-IATA entries
    }
    if (!is_numeric($lat) || !is_numeric($lon)) {
        continue;
    }
    $airports[$iata] = [
        'code'    => $iata,
        'city'    => clean($r[2] ?? $iata),
        'country' => clean($r[3] ?? ''),
        'lat'     => (float) $lat,
        'lon'     => (float) $lon,
    ];
}
fwrite(STDERR, sprintf("Parsed %d airports with valid IATA + coordinates\n", count($airports)));

/* ------------------------------ 2. routes ----------------------------- */
// routes.dat columns: airline,airlineId,src,srcId,dst,dstId,codeshare,stops,equip
$traffic = []; // IATA => raw appearance count (busy-ness proxy)
$pairs   = []; // "A|B" (A<B) => true, undirected unique city-pairs
foreach (readCsv("$rawDir/routes.dat") as $r) {
    [$src, $dst] = [$r[2] ?? '', $r[4] ?? ''];
    if (!isset($airports[$src], $airports[$dst]) || $src === $dst) {
        continue;
    }
    $traffic[$src] = ($traffic[$src] ?? 0) + 1;
    $traffic[$dst] = ($traffic[$dst] ?? 0) + 1;
    $key = $src < $dst ? "$src|$dst" : "$dst|$src";
    $pairs[$key] = true;
}

// Keep the N busiest airports.
arsort($traffic);
$keep = array_slice(array_keys($traffic), 0, $topN);
$keepSet = array_flip($keep);
fwrite(STDERR, sprintf("Selected top %d airports by traffic\n", count($keep)));

/* --------------------------- 3. write airports ------------------------- */
$aOut = fopen("$root/data/airports.csv", 'w');
fputcsv($aOut, ['code', 'city', 'country', 'lat', 'lon']);
foreach ($keep as $code) {
    $a = $airports[$code];
    fputcsv($aOut, [$a['code'], $a['city'], $a['country'], $a['lat'], $a['lon']]);
}
fclose($aOut);

/* ---------------------- 4. derive + write flights ---------------------- */
$fOut = fopen("$root/data/flights.csv", 'w');
fputcsv($fOut, ['number', 'from', 'to', 'cost', 'distance_km', 'duration_min', 'departure', 'fuel']);

$flightNumbers = [];
$n = 0;
foreach (array_keys($pairs) as $key) {
    [$a, $b] = explode('|', $key);
    if (!isset($keepSet[$a], $keepSet[$b])) {
        continue; // both endpoints must be in the curated set
    }
    $dist = haversineKm($airports[$a], $airports[$b]);
    if ($dist < 1) {
        continue;
    }
    $duration = (int) round($dist / KMH * 60) + TAXI_MIN;
    $cost     = round(COST_BASE + $dist * COST_PER_KM, 2);
    // Longer hauls cruise more fuel-efficiently (km/L); small deterministic jitter.
    $fuel     = round(10.5 + min($dist / 1100, 5.5) + mt_rand(-30, 30) / 100, 1);
    $dep      = sprintf('%02d:%02d', mt_rand(0, 23), [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55][mt_rand(0, 11)]);
    $number   = sprintf('SK%04d', ++$n);
    $flightNumbers[] = [$number, $a, $b];

    fputcsv($fOut, [$number, $a, $b, $cost, (int) round($dist), $duration, $dep, $fuel]);
}
fclose($fOut);
fwrite(STDERR, sprintf("Wrote %d real routes as flights\n", $n));

/* ------------------------- 5. synthesize passengers -------------------- */
$first = ['Aziz','Maria','John','Li','Fatima','David','Anna','Raj','Sophie','Ismoiljon',
          'Chen','Oliver','Emma','Mohammed','Yuki','Carlos','Aisha','Hiroshi','Elena','Omar',
          'Priya','Lucas','Mei','Ahmed','Olga','Daniel','Sara','Wei','Nadia','Tom'];
$last  = ['Khoshimov','Gonzalez','Smith','Wei','Al Sayed','Johnson','Schmidt','Patel','Martin','Umarov',
          'Yan','Brown','Wilson','Hassan','Tanaka','Garcia','Khan','Sato','Ivanova','Farouk',
          'Sharma','Silva','Lin','Mansour','Petrova','Cohen','Haddad','Zhang','Ahmadi','Nguyen'];
$tiers = ['Platinum', 'Gold', 'Silver', 'Economy', 'Economy', 'Economy']; // weighted toward Economy

$pOut = fopen("$root/data/passengers.csv", 'w');
fputcsv($pOut, ['pnr', 'name', 'tier', 'flight', 'seat']);
$flightCount = count($flightNumbers);
for ($i = 1; $i <= PAX_TOTAL && $flightCount > 0; $i++) {
    $name   = $first[mt_rand(0, count($first) - 1)] . ' ' . $last[mt_rand(0, count($last) - 1)];
    $tier   = $tiers[mt_rand(0, count($tiers) - 1)];
    $flight = $flightNumbers[mt_rand(0, $flightCount - 1)][0];
    $seat   = mt_rand(1, 42) . chr(mt_rand(65, 70)); // 1A .. 42F
    $pnr    = sprintf('SKN%05d', $i);
    fputcsv($pOut, [$pnr, $name, $tier, $flight, $seat]);
}
fclose($pOut);
fwrite(STDERR, sprintf("Synthesized %d passengers\n", min(PAX_TOTAL, $flightCount > 0 ? PAX_TOTAL : 0)));
fwrite(STDERR, "Done.\n");

/* ------------------------------- helpers ------------------------------- */

/** Yields each parsed CSV row from an OpenFlights .dat file. */
function readCsv(string $path): Generator
{
    $fh = fopen($path, 'r');
    if ($fh === false) {
        fwrite(STDERR, "Cannot open $path\n");
        exit(1);
    }
    while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
        yield $row;
    }
    fclose($fh);
}

/** Great-circle distance in km between two {lat,lon} airports. */
function haversineKm(array $a, array $b): float
{
    $r = 6371.0;
    $dLat = deg2rad($b['lat'] - $a['lat']);
    $dLon = deg2rad($b['lon'] - $a['lon']);
    $s = sin($dLat / 2) ** 2
       + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLon / 2) ** 2;
    return $r * 2 * asin(min(1.0, sqrt($s)));
}

function clean(string $s): string
{
    return trim($s) === '\N' ? '' : trim($s);
}
