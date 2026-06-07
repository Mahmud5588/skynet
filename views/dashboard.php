<?php
use SkyNet\Core\View;
/** @var array $airports @var array $flights @var array $passengers */

$tierCounts = ['Platinum' => 0, 'Gold' => 0, 'Silver' => 0, 'Economy' => 0];
foreach ($passengers as $p) { $tierCounts[$p->tier]++; }
?>
<div class="page-head">
    <span class="tag">Command Centre</span>
    <h1>Global Aviation Logistics &amp; Management System</h1>
    <p>A unified backend managing the lifecycle of flight operations, passenger handling and logistics —
       built on hand-implemented graphs, heaps, queues, stacks, trees and hash tables. Use the modules on
       the left to exercise each algorithm against live data.</p>
</div>

<div class="grid cols-4">
    <div class="stat"><div class="n">🌍 <?= count($airports) ?></div><div class="l">Airports (graph nodes)</div></div>
    <div class="stat"><div class="n">✈️ <?= count($flights) ?></div><div class="l">Direct flights (edges)</div></div>
    <div class="stat"><div class="n">👥 <?= count($passengers) ?></div><div class="l">Active bookings</div></div>
    <div class="stat"><div class="n">🧠 5</div><div class="l">DSA phases implemented</div></div>
</div>

<div class="grid cols-2 section-gap">
    <div class="card">
        <h2>🗺️ Module Map</h2>
        <p class="sub">Each phase of the brief maps to a module and a data structure.</p>
        <table>
            <thead><tr><th>Module</th><th>Structure / Algorithm</th><th>Complexity</th></tr></thead>
            <tbody>
                <tr><td>Navigation</td><td>Graph · Dijkstra · Kruskal/Prim</td><td class="complexity">O((V+E)log V)</td></tr>
                <tr><td>Terminal Ops</td><td>Max-Heap · Queue · Stack</td><td class="complexity">O(log n) / O(1)</td></tr>
                <tr><td>Bookings</td><td>Hash Table · AVL Tree</td><td class="complexity">O(1) / O(log n)</td></tr>
                <tr><td>Analytics</td><td>Quick/Merge Sort · KMP</td><td class="complexity">O(n log n) / O(n+m)</td></tr>
                <tr><td>Contingency</td><td>Recursive Backtracking</td><td class="complexity">O(V!)</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>🎟️ Passenger Mix</h2>
        <p class="sub">Ticket tiers drive the priority check-in heap.</p>
        <table>
            <thead><tr><th>Tier</th><th>Heap priority</th><th>Passengers</th></tr></thead>
            <tbody>
            <?php foreach ($tierCounts as $tier => $count): ?>
                <tr>
                    <td><span class="badge <?= $tier ?>"><?= $tier ?></span></td>
                    <td class="mono"><?= \SkyNet\Models\Passenger::TIERS[$tier] ?></td>
                    <td><?= $count ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card section-gap">
    <h2>🛫 Live Flight Schedule</h2>
    <p class="sub">Real airports &amp; routes from the OpenFlights dataset. Showing the first 100 of
       <?= number_format(count($flights)) ?> flights; weights below are used as graph edge costs.</p>
    <div class="scroll">
        <table>
            <thead><tr><th>Flight</th><th>Route</th><th>Cost (USD)</th><th>Distance</th><th>Duration</th><th>Departs</th><th>Fuel (km/L)</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($flights, 0, 100) as $f): ?>
                <tr>
                    <td class="mono"><?= View::e($f->number) ?></td>
                    <td><strong><?= View::e($f->from) ?></strong> → <strong><?= View::e($f->to) ?></strong></td>
                    <td>$<?= number_format($f->cost) ?></td>
                    <td><?= number_format($f->distanceKm) ?> km</td>
                    <td><?= intdiv($f->durationMin, 60) ?>h <?= $f->durationMin % 60 ?>m</td>
                    <td class="mono"><?= View::e($f->departure) ?></td>
                    <td><?= $f->fuelEfficiency ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
