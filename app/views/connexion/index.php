<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $app_env */
/** @var string $csrf_token */
/** @var string|null $message */
/** @var string|null $erreur */
/** @var string $email */

ob_start();
?>
<h2>Tout compte fait, une papeterie bien tenue.</h2>
<p>Clients, catalogue, commandes et stock réunis dans un seul outil simple.</p>
<ul class="auth-points">
    <li>Commandes et stock mis à jour ensemble</li>
    <li>Accès adaptés à chaque rôle</li>
    <li>Tableau de bord pour décider vite</li>
</ul>
<?php
$aside = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var formulaire = document.getElementById('formulaire-connexion');
        if (!formulaire) { return; }
        formulaire.addEventListener('submit', function () {
            var bouton = formulaire.querySelector('button[type="submit"]');
            if (bouton) {
                bouton.disabled = true;
                bouton.textContent = 'Connexion en cours…';
            }
        });
    });
</script>
<?php
$head = (string) ob_get_clean();

ob_start();
?>
<div class="auth-head">
    <h1>Bon retour</h1>
    <p>Connectez-vous pour reprendre la gestion de la papeterie.</p>
</div>

<form class="auth-form" id="formulaire-connexion" method="post" action="<?= app_e($base_url) ?>connexion">
    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

    <?php if (isset($message) && is_string($message) && $message !== '') : ?>
        <div class="alert alert-success" role="status">
            <span class="alert-icon" aria-hidden="true"><?= app_icon('check', 13) ?></span>
            <div><?= app_e($message) ?></div>
        </div>
    <?php endif; ?>

    <?php if (isset($erreur) && is_string($erreur) && $erreur !== '') : ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
            <div><?= app_e($erreur) ?></div>
        </div>
    <?php endif; ?>

    <div class="field">
        <label class="label-icon" for="email"><?= app_icon('mail', 14) ?><span>E-mail</span></label>
        <input id="email" name="email" type="email" autocomplete="username"
               placeholder="vous@papeterie.test" value="<?= app_e($email) ?>" required>
    </div>

    <div class="field">
        <label class="label-icon" for="mot_de_passe"><?= app_icon('lock', 14) ?><span>Mot de passe</span></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password"
               placeholder="Votre mot de passe" required>
    </div>

    <button class="btn btn-primary btn-block" type="submit">
        <?= app_icon('login', 16) ?>
        <span>Se connecter</span>
    </button>
</form>

<p class="auth-foot">
    <a href="<?= app_e($base_url) ?>mot-de-passe-oublie">Mot de passe oublié ?</a>
</p>

<p class="auth-foot">Pas encore de compte ? <a href="<?= app_e($base_url) ?>inscription">Créer un compte</a></p>

<?php if ($app_env === 'development') : ?>
<div class="demo-box">
    <strong class="label-icon"><?= app_icon('key', 14) ?><span>Comptes de démonstration</span></strong>
    <code>admin@papeterie.test</code> · <code>gestion@papeterie.test</code><br>
    <code>lala@papeterie.test</code> · <code>toky@papeterie.test</code><br>
    Mot de passe : <code>Passw0rd!</code>
</div>
<?php endif; ?>
<?php
$body = (string) ob_get_clean();

$this->render('auth', [
    'title' => 'Connexion · Papeterie',
    'head' => $head,
    'aside' => $aside,
    'body' => $body,
]);
