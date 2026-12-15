<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var array<string, mixed>|null $utilisateur_connecte */
/** @var string|null $message */

$texte = isset($message) && is_string($message) && trim($message) !== ''
    ? trim($message)
    : "La page ou la ressource que vous recherchez n'existe pas ou a été déplacée.";
$connecte = isset($utilisateur_connecte) && is_array($utilisateur_connecte);

ob_start();
?>
<section class="card error-card" role="status">
    <span class="error-badge error-badge-404">
        <?= app_icon('search', 14) ?>
        <span>Page introuvable</span>
    </span>
    <p class="error-code">404</p>
    <h1 class="error-title">Ressource introuvable</h1>
    <p class="error-message"><?= app_e($texte) ?></p>
    <div class="error-actions">
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>">
            <?= app_icon('home', 15) ?>
            <span>Retour à l'accueil</span>
        </a>
        <?php if ($connecte) : ?>
            <a class="btn btn-secondary" href="<?= app_e($base_url) ?>commandes">
                <?= app_icon('orders', 15) ?>
                <span>Commandes</span>
            </a>
        <?php endif; ?>
    </div>
</section>
<?php
$contenuCarte = (string) ob_get_clean();

if ($connecte) {
    ob_start();
    ?>
    <a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
        <?= app_icon('home', 14) ?>
        <span>Accueil</span>
    </a>
    <span class="sep">/</span>
    <span class="current">Page introuvable (404)</span>
    <?php
    $breadcrumb = (string) ob_get_clean();

    $this->render('layout', [
        'title' => '404 · Page introuvable · Papeterie',
        'page' => '',
        'breadcrumb' => $breadcrumb,
        'body' => $contenuCarte,
    ]);
    return;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 · Page introuvable · Papeterie</title>
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/maquettes.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/app.css">
</head>
<body>
    <main class="error-shell">
        <?= $contenuCarte ?>
    </main>
</body>
</html>
