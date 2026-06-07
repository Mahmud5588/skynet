<?php
use SkyNet\Core\View;
use SkyNet\Services\DataStore;
/** @var array $airports
 *  @var array|null $route @var string|null $routeError @var array $sel
 *  @var array|null $mst @var string|null $mstMetric */

$sel = $sel ?? ['from' => '', 'to' => '', 'metric' => 'cost'];
$unit = static fn (string $m) => match ($m) { 'distance' => 'km', 'time' => 'min', default => 'USD' };
$fmt  = static function (float $v, string $m): string {
    return $m === 'cost' ? '$' . number_format($v) : number_format($v) . ' ' . ($m === 'distance' ? 'km' : 'min');
};
$label = static function (string $code) use ($airports): string {
    return isset($airports[$code]) ? $airports[$code]->label() : $code;
};
?>
<div class="page-head">
    <span class="tag">Phase 1 · Graphs</span>
    <h1>Global Navigation &amp; Infrastructure</h1>
    <p>Airports are nodes, direct flights are weighted edges (cost, distance or time). Dijkstra finds the
       single cheapest route; Kruskal and Prim build the minimum-cost backup network linking every airport.</p>
</div>

<div class="grid cols-2">
    <!-- Dijkstra -->
    <div class="card">
        <h2>🧭 Shortest Route <span class="badge info">Dijkstra · O((V+E)log V)</span></h2>
        <p class="sub">Most cost-effective path between two cities.</p>
        <form method="post" action="/network/route">
            <div class="row">
                <div class="field">
                    <label>Origin</label>
                    <select name="from">
                        <?php foreach ($airports as $code => $a): ?>
                            <option value="<?= $code ?>" <?= $sel['from'] === $code ? 'selected' : '' ?>><?= View::e($a->label()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Destination</label>
                    <select name="to">
                        <?php foreach ($airports as $code => $a): ?>
                            <option value="<?= $code ?>" <?= $sel['to'] === $code ? 'selected' : '' ?>><?= View::e($a->label()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:130px">
                    <label>Optimise</label>
                    <select name="metric">
                        <?php foreach (['cost' => 'Cost', 'distance' => 'Distance', 'time' => 'Time'] as $m => $lab): ?>
                            <option value="<?= $m ?>" <?= $sel['metric'] === $m ? 'selected' : '' ?>><?= $lab ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn">Find Route</button>
            </div>
        </form>

        <?php if (!empty($routeError)): ?>
            <div class="alert"><?= View::e($routeError) ?></div>
        <?php elseif (!empty($route) && $route['distance'] !== null): ?>
            <div class="section-gap">
                <div class="pill-path">
                    <?php foreach ($route['path'] as $i => $node): ?>
                        <?php if ($i) echo '<span class="arrow">→</span>'; ?>
                        <span class="node" title="<?= View::e($label($node)) ?>"><?= View::e($node) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="kpi-row">
                    <div class="kpi"><b>📈 <?= $fmt($route['distance'], $route['metric']) ?></b>Total <?= $route['metric'] ?></div>
                    <div class="kpi"><b>🦘 <?= count($route['path']) - 1 ?></b>Hops</div>
                    <div class="kpi"><b>📍 <?= count($route['visitedOrder']) ?></b>Nodes settled</div>
                </div>
                <p class="muted" style="font-size:12px;margin-top:8px">
                    Settle order: <span class="mono"><?= View::e(implode(' · ', $route['visitedOrder'])) ?></span>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- MST -->
    <div class="card">
        <h2>🛰️ Backup Network <span class="badge info">MST · Kruskal &amp; Prim</span></h2>
        <p class="sub">Lowest-cost set of links that still connects every airport.</p>
        <form method="post" action="/network/mst">
            <div class="row">
                <div class="field">
                    <label>Cost metric</label>
                    <select name="metric">
                        <?php foreach (['cost' => 'Cost', 'distance' => 'Distance', 'time' => 'Time'] as $m => $lab): ?>
                            <option value="<?= $m ?>" <?= ($mstMetric ?? 'cost') === $m ? 'selected' : '' ?>><?= $lab ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn">Build Backup Network</button>
            </div>
        </form>

        <?php if (!empty($mst)): ?>
            <?php $k = $mst['kruskal']; $p = $mst['prim']; ?>
            <div class="section-gap kpi-row">
                <div class="kpi"><b>📊 <?= $fmt($k['totalCost'], $mstMetric) ?></b>Kruskal total</div>
                <div class="kpi"><b>📈 <?= $fmt($p['totalCost'], $mstMetric) ?></b>Prim total</div>
                <div class="kpi"><b>🔗 <?= count($k['edges']) ?></b>Links (V−1)</div>
                <div class="kpi"><b>✅ <?= $k['connected'] ? 'Yes' : 'No' ?></b>Fully connected</div>
            </div>
            <?php if (abs($k['totalCost'] - $p['totalCost']) < 0.001): ?>
                <p class="muted" style="font-size:12px;margin:8px 0">✔ Both algorithms agree on the minimum total — as theory predicts for a connected graph.</p>
            <?php endif; ?>
            <table class="section-gap">
                <thead><tr><th>#</th><th>Link</th><th>Weight</th></tr></thead>
                <tbody>
                <?php foreach ($k['edges'] as $i => $e): ?>
                    <tr>
                        <td class="mono"><?= $i + 1 ?></td>
                        <td><strong><?= View::e($e['from']) ?></strong> ↔ <strong><?= View::e($e['to']) ?></strong></td>
                        <td><?= $fmt($e['weight'], $mstMetric) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
