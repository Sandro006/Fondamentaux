<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $email */
/** @var string|null $message */
/** @var string|null $erreur */
/** @var string|null $lien */

ob_start();
?>
<h2>Un lien sécurisé, puis c'est reparti.</h2>
<p>Indiquez l'e-mail de votre compte : nous vous envoyons un lien valable une heure.</p>
<ul class="auth-points">
    <li>Lien à usage unique</li>
    <li>Aucune information sur les comptes existants</li>
    <li>Mot de passe choisi par vous, jamais envoyé par e-mail</li>
</ul>
<?php
$aside = (string) ob_get_clean();

ob_start();
?>
<div class="auth-head">
    <h1>Mot de passe oublié</h1>
    <p>Saisissez l'e-mail utilisé pour vous connecter.</p>
</div>

<form class="auth-form" method="post" action="<?= app_e($base_url) ?>mot-de-passe-oublie">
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

    <?php if (isset($lien) && is_string($lien) && $lien !== '') : ?>
        <div class="demo-box">
            <strong class="label-icon"><?= app_icon('key', 14) ?><span>Lien de test (développement)</span></strong>
            <a href="<?= app_e($lien) ?>"><?= app_e($lien) ?></a>
        </div>
    <?php endif; ?>

    <div class="field">
        <label class="label-icon" for="email"><?= app_icon('mail', 14) ?><span>E-mail</span></label>
        <input id="email" name="email" type="email" autocomplete="username" maxlength="254"
               placeholder="vous@papeterie.test" value="<?= app_e($email) ?>" required>
    </div>

    <button class="btn btn-primary btn-block" type="submit">
        <?= app_icon('mail', 16) ?>
        <span>Envoyer le lien</span>
    </button>
</form>

<p class="auth-foot">
    <a href="<?= app_e($base_url) ?>connexion">Retour à la connexion</a>
</p>
<?php
$body = (string) ob_get_clean();

$this->render('auth', [
    'title' => 'Mot de passe oublié · Papeterie',
    'aside' => $aside,
    'body' => $body,
]);
