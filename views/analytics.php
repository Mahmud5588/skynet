<?php
use SkyNet\Core\View;
/** @var ?array $sortResult @var ?string $sortField
 *  @var ?array $searchResult @var ?string $searchError @var ?string $pattern */
$sortField = $sortField ?? 'departure';
?>
<div class="page-head">
    <span class="tag">Phase 4 · Sorting &amp; Strings</span>
    <h1>Analytics &amp; String Processing</h1>
    <p>QuickSort and MergeSort organise the daily schedule and are benchmarked head-to-head, while the
       Knuth-Morris-Pratt algorithm searches the passenger manifest in O(n + m).</p>
</div>

<div class="grid cols-2">
    <!-- SORTING -->
    <div class="card">
        <h2>📊 Schedule Sort <span class="badge info">Quick vs Merge</span></h2>
        <p class="sub">Sort the schedule and compare the two algorithms' work.</p>
        <form method="post" action="/analytics/sort">
            <div class="row">
                <div class="field"><label>Sort by</label>
                    <select name="field">
                        <option value="departure" <?= $sortField==='departure'?'selected':'' ?>>Departure time</option>
                        <option value="fuel" <?= $sortField==='fuel'?'selected':'' ?>>Fuel efficiency</option>
                        <option value="cost" <?= $sortField==='cost'?'selected':'' ?>>Cost</option>
                    </select>
                </div>
                <button class="btn">Sort &amp; Compare</button>
            </div>
        </form>

        <?php if (!empty($sortResult)): ?>
            <table class="section-gap">
                <thead><tr><th>Algorithm</th><th>Comparisons</th><th>Moves</th><th>Time (µs)</th></tr></thead>
                <tbody>
                <?php foreach ($sortResult['comparison'] as $name => $m): ?>
                    <tr>
                        <td><strong><?= $name ?></strong></td>
                        <td class="mono"><?= $m['comparisons'] ?></td>
                        <td class="mono"><?= $m['operations'] ?></td>
                        <td class="mono"><?= $m['micros'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php foreach ($sortResult['comparison'] as $name => $m): ?>
                <p class="muted" style="font-size:12px;margin-top:6px"><strong><?= $name ?>:</strong> <?= View::e($m['note']) ?></p>
            <?php endforeach; ?>

            <p class="muted" style="font-size:12px;margin-top:6px">Sorted
                <?= number_format(count($sortResult['sorted'])) ?> flights; showing the first 100.</p>
            <div class="scroll section-gap">
                <table>
                    <thead><tr><th>Flight</th><th>Route</th><th>Departs</th><th>Fuel</th><th>Cost</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($sortResult['sorted'], 0, 100) as $f): ?>
                        <tr>
                            <td class="mono"><?= View::e($f->number) ?></td>
                            <td><?= View::e($f->from) ?>→<?= View::e($f->to) ?></td>
                            <td class="mono"><?= View::e($f->departure) ?></td>
                            <td><?= $f->fuelEfficiency ?></td>
                            <td>$<?= number_format($f->cost) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- KMP SEARCH -->
    <div class="card">
        <h2>🔎 Manifest Search <span class="badge info">KMP · O(n + m)</span></h2>
        <p class="sub">Case-insensitive substring search across all passenger names.</p>
        <form method="post" action="/analytics/search">
            <div class="row">
                <div class="field"><label>Name / substring</label>
                    <input type="text" name="pattern" placeholder="e.g. Khoshimov or 'an'" value="<?= View::e($pattern ?? '') ?>">
                </div>
                <button class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($searchError)): ?>
            <div class="alert"><?= View::e($searchError) ?></div>
        <?php elseif (!empty($searchResult)): ?>
            <div class="kpi-row section-gap">
                <div class="kpi"><b>🎯 <?= count($searchResult['matches']) ?></b>Matches</div>
                <div class="kpi"><b>🔤 <?= $searchResult['comparisons'] ?></b>Char comparisons</div>
                <div class="kpi"><b>📏 <?= $searchResult['manifestLength'] ?></b>Manifest length</div>
            </div>
            <?php if ($searchResult['matches'] === []): ?>
                <div class="empty">No passenger name matched.</div>
            <?php else: ?>
                <table class="section-gap">
                    <thead><tr><th>Passenger</th><th>PNR</th><th>Offset</th></tr></thead>
                    <tbody>
                    <?php foreach ($searchResult['matches'] as $m): ?>
                        <tr>
                            <td><?= View::e($m['name']) ?></td>
                            <td class="mono"><?= View::e($m['pnr']) ?></td>
                            <td class="mono"><?= $m['offset'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
