<?php
use SkyNet\Core\View;
/** @var array $airports @var ?array $result @var ?string $error @var array $sel */
$sel = $sel ?? ['from' => '', 'to' => '', 'blocked' => []];
?>
<div class="page-head">
    <span class="tag">Phase 5 · Backtracking</span>
    <h1>Contingency Planning</h1>
    <p>When a hub closes, recursive backtracking enumerates every simple route that avoids the blocked
       airports, so operations can pick a viable alternative. Dijkstra picks the single best of them.</p>
</div>

<div class="card">
    <h2>🚨 Reroute Around Closures <span class="badge info">DFS Backtracking</span></h2>
    <p class="sub">Select an origin, destination and any airports that are currently unavailable.</p>
    <form method="post" action="/contingency/reroute">
        <div class="row">
            <div class="field"><label>Origin</label>
                <select name="from">
                    <?php foreach ($airports as $code => $a): ?>
                        <option value="<?= $code ?>" <?= $sel['from']===$code?'selected':'' ?>><?= View::e($a->label()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label>Destination</label>
                <select name="to">
                    <?php foreach ($airports as $code => $a): ?>
                        <option value="<?= $code ?>" <?= $sel['to']===$code?'selected':'' ?>><?= View::e($a->label()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn">Find Alternatives</button>
        </div>
        <div class="field section-gap">
            <label>Blocked airports (airspace closed)</label>
            <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:6px">
                <?php foreach ($airports as $code => $a): ?>
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text);text-transform:none;letter-spacing:0">
                        <input type="checkbox" name="blocked[]" value="<?= $code ?>" <?= in_array($code, $sel['blocked'], true)?'checked':'' ?>>
                        <?= View::e($code) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </form>
</div>

<?php if (!empty($error)): ?>
    <div class="alert"><?= View::e($error) ?></div>
<?php elseif (!empty($result)): ?>
    <div class="grid cols-2 section-gap">
        <div class="card">
            <h2>⭐ Recommended (optimal)</h2>
            <?php if (($result['optimal']['distance'] ?? null) !== null): ?>
                <div class="pill-path">
                    <?php foreach ($result['optimal']['path'] as $i => $n): ?>
                        <?php if ($i) echo '<span class="arrow">→</span>'; ?>
                        <span class="node"><?= View::e($n) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="kpi-row"><div class="kpi"><b>$<?= number_format($result['optimal']['distance']) ?></b>Cheapest valid route</div></div>
            <?php else: ?>
                <div class="empty">No valid optimal route on the reduced network.</div>
            <?php endif; ?>
        </div>
        <div class="card">
            <h2>📈 Search Stats</h2>
            <div class="kpi-row">
                <div class="kpi"><b><?= count($result['routes']) ?></b>Alternative routes found</div>
                <div class="kpi"><b><?= $result['explored'] ?></b>Nodes explored (DFS)</div>
            </div>
            <p class="muted" style="font-size:12px;margin-top:10px">Backtracking explores all simple paths — exponential in the worst case, bounded here by a max depth and by pruning blocked nodes.</p>
            <?php if (!empty($result['truncated'])): ?>
                <p class="muted" style="font-size:12px;margin-top:6px">⚠ Search capped early on this dense network — showing the first routes found, not an exhaustive enumeration.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card section-gap">
        <h2>🛤️ All Viable Alternatives</h2>
        <p class="sub">Ranked cheapest first. Each avoids every blocked airport.</p>
        <?php if ($result['routes'] === []): ?>
            <div class="empty">No alternatives available.</div>
        <?php else: ?>
            <table>
                <thead><tr><th>#</th><th>Route</th><th>Hops</th><th>Cost</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($result['routes'], 0, 25) as $i => $r): ?>
                    <tr>
                        <td class="mono"><?= $i + 1 ?></td>
                        <td>
                            <div class="pill-path" style="margin:0">
                                <?php foreach ($r['path'] as $j => $n): ?>
                                    <?php if ($j) echo '<span class="arrow">→</span>'; ?>
                                    <span class="node" style="padding:4px 9px"><?= View::e($n) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td><?= count($r['path']) - 1 ?></td>
                        <td>$<?= number_format($r['cost']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (count($result['routes']) > 25): ?>
                <p class="muted" style="font-size:12px;margin-top:8px">Showing 25 of <?= count($result['routes']) ?> routes.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
