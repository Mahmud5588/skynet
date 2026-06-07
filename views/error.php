<?php use SkyNet\Core\View; /** @var string $title @var string $message */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= View::e($title) ?></title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div style="display:grid;place-items:center;min-height:100vh;text-align:center;padding:20px">
    <div class="card" style="max-width:480px">
        <h1 style="font-size:28px;margin-bottom:10px">✈ <?= View::e($title) ?></h1>
        <p class="muted"><?= View::e($message) ?></p>
        <p style="margin-top:18px"><a class="btn" href="/">Return to Command Centre</a></p>
    </div>
</div>
</body>
</html>
