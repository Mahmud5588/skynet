<?php
use SkyNet\Core\View;

/** @var string $content */
/** @var string $active */
/** @var string $title */

$nav = [
    'dashboard'   => ['/', 'Command Centre'],
    'map'         => ['/map', 'Network Map'],
    'network'     => ['/network', 'Navigation'],
    'operations'  => ['/operations', 'Terminal Ops'],
    'bookings'    => ['/bookings', 'Bookings'],
    'analytics'   => ['/analytics', 'Analytics'],
    'contingency' => ['/contingency', 'Contingency'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title) ?></title>
    <link rel="stylesheet" href="/assets/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">✈</span>
            <div>
                <strong>SkyNet</strong>
                <small>Aviation Logistics</small>
            </div>
        </div>
        <nav>
            <?php foreach ($nav as $key => [$href, $label]): ?>
                <a href="<?= $href ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                    <span class="dot"></span><?= View::e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="content">
        <?= $content ?>
    </main>
</div>
<script src="/assets/app.js"></script>
</html>
