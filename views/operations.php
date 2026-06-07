<?php
use SkyNet\Core\View;
/** @var array $checkin @var array $boarding @var array $cargo @var ?string $flash @var array $tiers */
?>
<div class="page-head">
    <span class="tag">Phase 2 · Heaps, Queues &amp; Stacks</span>
    <h1>Terminal Operations</h1>
    <p>Three live structures, persisted in your session. Check-in is a priority Max-Heap (served by tier),
       the boarding gate is a FIFO queue, and the cargo hold is a LIFO stack.</p>
</div>

<?php if (!empty($flash)): ?><div class="flash"><?= View::e($flash) ?></div><?php endif; ?>

<div style="display:flex;justify-content:flex-end;margin-bottom:14px">
    <form method="post" action="/operations/reset">
        <button class="btn ghost sm" data-confirm="Clear all check-in, boarding and cargo state?">Reset all structures</button>
    </form>
</div>

<div class="grid cols-3">
    <!-- CHECK-IN : MAX-HEAP -->
    <div class="card">
        <h2>🛂 Check-in <span class="badge info">Max-Heap</span></h2>
        <p class="sub">Served by ticket tier, not arrival. <span class="complexity">insert/extract O(log n)</span></p>
        <form method="post" action="/operations/checkin/add">
            <div class="field"><label>Passenger name</label><input type="text" name="name" placeholder="e.g. Jane Doe"></div>
            <div class="field" style="margin-top:10px"><label>Tier</label>
                <select name="tier">
                    <?php foreach ($tiers as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="row" style="margin-top:12px">
                <button class="btn sm">Check in</button>
                <button class="btn ghost sm" formaction="/operations/checkin/serve">Serve next ▸</button>
            </div>
        </form>
        <div class="col-stack section-gap">
            <?php if ($checkin === []): ?>
                <div class="empty">Queue empty</div>
            <?php else: foreach ($checkin as $i => $p): ?>
                <div class="queue-item <?= $i === 0 ? 'front' : '' ?>">
                    <span><?= $i === 0 ? '▸ ' : '' ?><?= View::e($p->name) ?></span>
                    <span class="badge <?= $p->tier ?>"><?= $p->tier ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- BOARDING : QUEUE -->
    <div class="card">
        <h2>🚪 Boarding <span class="badge info">FIFO Queue</span></h2>
        <p class="sub">First arrival boards first. <span class="complexity">enqueue/dequeue O(1)</span></p>
        <form method="post" action="/operations/boarding/add">
            <div class="field"><label>Passenger name</label><input type="text" name="name" placeholder="e.g. Sam Lee"></div>
            <div class="row" style="margin-top:12px">
                <button class="btn sm">Join gate</button>
                <button class="btn ghost sm" formaction="/operations/boarding/next">Board next ▸</button>
            </div>
        </form>
        <div class="col-stack section-gap">
            <?php if ($boarding === []): ?>
                <div class="empty">Gate empty</div>
            <?php else: foreach ($boarding as $i => $p): ?>
                <div class="queue-item <?= $i === 0 ? 'front' : '' ?>">
                    <span><?= $i === 0 ? '▸ front · ' : '' ?><?= View::e($p->name) ?></span>
                    <span class="muted mono">#<?= $i + 1 ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- CARGO : STACK -->
    <div class="card">
        <h2>📦 Cargo Hold <span class="badge info">LIFO Stack</span></h2>
        <p class="sub">Last loaded, first unloaded. <span class="complexity">push/pop O(1)</span></p>
        <form method="post" action="/operations/cargo/load">
            <div class="field"><label>Container ID</label><input type="text" name="container" placeholder="e.g. ULD-4471"></div>
            <div class="row" style="margin-top:12px">
                <button class="btn sm">Load</button>
                <button class="btn ghost sm" formaction="/operations/cargo/unload">Unload top ▸</button>
            </div>
        </form>
        <div class="col-stack section-gap">
            <?php if ($cargo === []): ?>
                <div class="empty">Hold empty</div>
            <?php else: foreach ($cargo as $i => $c): ?>
                <div class="stack-item <?= $i === 0 ? 'top' : '' ?>">
                    <span><?= $i === 0 ? '▲ top · ' : '' ?><span class="mono"><?= View::e($c) ?></span></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
