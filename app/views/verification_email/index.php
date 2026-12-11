<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var bool|null $verifie */
/** @var array{email: string, expire_le: string}|null $en_attente */
/** @var bool $connecte */
/** @var string|null $message */
/** @var string|null $erreur */

$verifieListe = isset($verifie) && is_bool($verifie) ? $verifie : null;
$enAttenteListe = isset($en_attente) && is_array($en_attente) ? $en_attente : null;
$connecteListe = isset($connecte) && is_bool($connecte) ? $connecte : false;
$emailEnAttente = $enAttenteListe !== null && isset($enAttenteListe['email']) && is_string($enAttenteListe['email'])
    ? $enAttenteListe['email']
    : '';
$expireEnAttente = $enAttenteListe !== null && isset($enAttenteListe['expire_le']) && is_string($enAttenteListe['expire_le'])
    ? substr($enAttenteListe['expire_le'], 0, 16)
    : '';

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Vérification e-mail</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Compte</p>
        <h1>Vérification de l'adresse e-mail</h1>
        <p class="page-sub">Confirmez votre adresse pour débloquer les actions d'écriture.</p>
    </div>
</div>

<?php if (isset($message) && is_string($message) && $message !== '') : ?>
    <div class="alert alert-success" role="status" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('check', 13) ?></span>
        <div><?= app_e($message) ?></div>
    </div>
<?php endif; ?>

<?php if (isset($erreur) && is_string($erreur) && $erreur !== '') : ?>
    <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div><?= app_e($erreur) ?></div>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card-body">
        <h2 class="label-icon">
            <?= app_icon('mail', 16) ?>
            <span>État de l'adresse</span>
        </h2>

        <?php if (!$connecteListe) : ?>
            <p class="hint" style="margin-bottom: 16px;">
                Connectez-vous pour renvoyer un lien de vérification.
            </p>
            <a class="btn btn-secondary" href="<?= app_e($base_url) ?>connexion">
                <?= app_icon('login', 15) ?>
                <span>Se connecter</span>
            </a>
        <?php elseif ($verifieListe === true) : ?>
            <div class="alert alert-success" role="status">
                <span class="alert-icon" aria-hidden="true"><?= app_icon('check', 13) ?></span>
                <div>Votre adresse e-mail est vérifiée.</div>
            </div>
        <?php else : ?>
            <div class="alert alert-warning" role="status" style="margin-bottom: 16px;">
                <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
                <div>
                    Votre adresse e-mail n'est pas encore vérifiée.
                    Les actions d'écriture (clients, produits, commandes…) restent bloquées
                    tant que le lien reçu par e-mail n'a pas été ouvert.
                </div>
            </div>

            <form class="form-stack" method="post" action="<?= app_e($base_url) ?>verification-email/renvoyer">
                <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        <?= app_icon('mail', 16) ?>
                        <span>Renvoyer le lien de vérification</span>
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($connecteListe && $emailEnAttente !== '') : ?>
            <div class="demo-box" style="margin-top: 16px;">
                <strong class="label-icon"><?= app_icon('info', 14) ?><span>Changement d'adresse en attente</span></strong>
                <p>
                    La nouvelle adresse <code><?= app_e($emailEnAttente) ?></code> sera active
                    après ouverture du lien reçu. L'ancienne adresse reste valable jusque-là.
                </p>
                <p class="hint">Lien valable jusqu'au <?= app_e($expireEnAttente) ?> (UTC).</p>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Vérification e-mail · Papeterie',
    'page' => 'verification_email',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
