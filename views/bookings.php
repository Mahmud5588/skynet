<?php
use SkyNet\Core\View;
/** @var array $pnrStats @var int $treeHeight
 *  @var ?\SkyNet\Models\Passenger $passenger @var ?string $lookupError @var ?string $pnrInput
 *  @var ?array $rangeResults @var ?array $range */
?>
<div class="page-head">
    <span class="tag">Phase 3 · Trees &amp; Hashing</span>
    <h1>Bookings &amp; High-Speed Search</h1>
    <p>A hash table maps each PNR to a passenger profile for O(1) security checks, while an AVL tree keyed by
       price answers range queries in O(log n + k).</p>
</div>

<div class="grid cols-2">
    <!-- HASH TABLE -->
    <div class="card">
        <h2>🔐 PNR Lookup <span class="badge info">Hash Table · O(1) avg</span></h2>
        <p class="sub">Instant retrieval by Passenger Name Record.</p>
        <form method="post" action="/bookings/lookup">
            <div class="row">
                <div class="field"><label>PNR</label>
                    <input type="text" name="pnr" placeholder="e.g. SKN001" value="<?= View::e($pnrInput ?? '') ?>">
                </div>
                <button class="btn">Lookup</button>
            </div>
        </form>

        <?php if (!empty($lookupError)): ?>
            <div class="alert"><?= View::e($lookupError) ?></div>
        <?php elseif (!empty($passenger)): ?>
            <table class="section-gap">
                <tbody>
                    <tr><th>Name</th><td><?= View::e($passenger->name) ?></td></tr>
                    <tr><th>PNR</th><td class="mono"><?= View::e($passenger->pnr) ?></td></tr>
                    <tr><th>Tier</th><td><span class="badge <?= $passenger->tier ?>"><?= $passenger->tier ?></span></td></tr>
                    <tr><th>Flight</th><td class="mono"><?= View::e($passenger->flightNumber) ?></td></tr>
                    <tr><th>Seat</th><td class="mono"><?= View::e($passenger->seat) ?></td></tr>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="kpi-row section-gap">
            <div class="kpi"><b><?= $pnrStats['size'] ?></b>Records</div>
            <div class="kpi"><b><?= $pnrStats['capacity'] ?></b>Buckets</div>
            <div class="kpi"><b><?= $pnrStats['loadFactor'] ?></b>Load factor</div>
        </div>
        <p class="muted" style="font-size:12px;margin-top:6px">
            Try <span class="mono">SKN001</span>–<span class="mono">SKN015</span>. Load factor stays below 0.75 by auto-rehashing.
        </p>
    </div>

    <!-- AVL RANGE -->
    <div class="card">
        <h2>💰 Price Range Query <span class="badge info">AVL Tree · O(log n + k)</span></h2>
        <p class="sub">All flights priced within a band, sorted ascending.</p>
        <form method="post" action="/bookings/range">
            <div class="row">
                <div class="field"><label>Min $</label><input type="number" name="low" value="<?= View::e($range['low'] ?? 200) ?>" step="10"></div>
                <div class="field"><label>Max $</label><input type="number" name="high" value="<?= View::e($range['high'] ?? 500) ?>" step="10"></div>
                <button class="btn">Query</button>
            </div>
        </form>
        <p class="muted" style="font-size:12px;margin-top:8px">Tree height: <b class="mono"><?= $treeHeight ?></b> (balanced ⇒ ≈ log₂ n).</p>

        <?php if (isset($rangeResults)): ?>
            <?php if ($rangeResults === []): ?>
                <div class="empty">No flights in that price band</div>
            <?php else: ?>
                <div class="scroll section-gap">
                    <table>
                        <thead><tr><th>Flight</th><th>Route</th><th>Price</th></tr></thead>
                        <tbody>
                        <?php foreach ($rangeResults as $f): ?>
                            <tr>
                                <td class="mono"><?= View::e($f->number) ?></td>
                                <td><strong><?= View::e($f->from) ?></strong> → <strong><?= View::e($f->to) ?></strong></td>
                                <td>$<?= number_format($f->cost) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="muted" style="font-size:12px;margin-top:8px"><?= count($rangeResults) ?> flight(s) matched.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
