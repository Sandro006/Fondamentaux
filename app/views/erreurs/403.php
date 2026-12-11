<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var array<string, mixed>|null $utilisateur_connecte */
/** @var string|null $message */

$texte = isset($message) && is_string($message) && trim($message) !== ''
    ? trim($message)
    : "Vous n'avez pas les droits nécessaires pour accéder à cette ressource.";
$connecte = isset($utilisateur_connecte) && is_array($utilisateur_connecte);

ob_start();
?>
<section class="card error-card" role="alert">
    <span class="error-badge error-badge-403">
        <?= app_icon('lock', 14) ?>
        <span>Accès refusé</span>
    </span>
    <p class="error-code">403</p>
    <h1 class="error-title">Action non autorisée</h1>
    <p class="error-message"><?= app_e($texte) ?></p>
    <div class="error-actions">
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>">
            <?= app_icon('home', 15) ?>
            <span>Retour à l'accueil</span>
        </a>
        <?php if (!$connecte) : ?>
            <a class="btn btn-secondary" href="<?= app_e($base_url) ?>connexion">
                <?= app_icon('login', 15) ?>
                <span>Se connecter</span>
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
    <span class="current">Accès refusé (403)</span>
    <?php
    $breadcrumb = (string) ob_get_clean();

    $this->render('layout', [
        'title' => '403 · Accès refusé · Papeterie',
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
    <title>403 · Accès refusé · Papeterie</title>
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/maquettes.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/app.css">
</head>
<body>
    <main class="error-shell">
        <?= $contenuCarte ?>
    </main>
</body>
</html>
