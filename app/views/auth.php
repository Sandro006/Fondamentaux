<?php

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/** @var string $base_url */
/** @var string|null $title */
/** @var string|null $head */
/** @var string|null $aside */
/** @var string|null $body */

$titrePage = isset($title) && is_string($title) && $title !== '' ? $title : 'Papeterie';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= app_e($titrePage) ?></title>
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/maquettes.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/app.css">
    <?= $head ?? '' ?>
</head>
<body>
    <div class="auth">
        <aside class="auth-aside">
            <a class="brand" href="<?= app_e($base_url) ?>">
                <span class="brand-mark">P</span>
                <span class="brand-name">Papeterie<small>Gestion</small></span>
            </a>
            <div class="auth-quote">
                <?= $aside ?? '' ?>
            </div>
            <div class="auth-aside-foot">Application de gestion de papeterie</div>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                <?= $body ?? '' ?>
            </div>
        </main>
    </div>
</body>
</html>
