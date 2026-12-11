<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $jeton */
/** @var bool $jeton_valide */
/** @var array<string, string> $erreurs */
/** @var string|null $erreur */

$jetonTexte = isset($jeton) && is_string($jeton) ? $jeton : '';
$jetonValide = isset($jeton_valide) && $jeton_valide === true;
$erreursListe = isset($erreurs) && is_array($erreurs) ? $erreurs : [];

ob_start();
?>
<h2>Choisissez un nouveau mot de passe.</h2>
<p>Le lien ne sert qu'une fois. Après validation, tous les autres liens de réinitialisation sont annulés.</p>
<ul class="auth-points">
    <li>8 caractères minimum</li>
    <li>Une phrase longue est plus sûre</li>
    <li>Reconnexion immédiate après le changement</li>
</ul>
<?php
$aside = (string) ob_get_clean();

ob_start();
?>
<div class="auth-head">
    <h1>Nouveau mot de passe</h1>
    <p>Choisissez un mot de passe solide pour votre compte.</p>
</div>

<?php if (isset($erreur) && is_string($erreur) && $erreur !== '') : ?>
    <div class="alert alert-error" role="alert">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div><?= app_e($erreur) ?></div>
    </div>
<?php endif; ?>

<?php if (!$jetonValide) : ?>
    <p class="auth-foot">
        <a href="<?= app_e($base_url) ?>mot-de-passe-oublie">Demander un nouveau lien</a>
    </p>
<?php else : ?>
    <form class="auth-form" method="post" action="<?= app_e($base_url) ?>reinitialisation/<?= app_e($jetonTexte) ?>">
        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

        <div class="field<?= isset($erreursListe['mot_de_passe']) ? ' has-error' : '' ?>">
            <label class="label-icon" for="mot_de_passe"><?= app_icon('lock', 14) ?><span>Nouveau mot de passe</span></label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password"
                   minlength="8" maxlength="72" placeholder="8 caractères minimum" required
                   <?= isset($erreursListe['mot_de_passe']) ? 'aria-invalid="true" aria-describedby="erreur-mot-de-passe"' : '' ?>>
            <?php if (isset($erreursListe['mot_de_passe'])) : ?>
                <span class="error" id="erreur-mot-de-passe" role="alert"><?= app_e($erreursListe['mot_de_passe']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field<?= isset($erreursListe['confirmation']) ? ' has-error' : '' ?>">
            <label class="label-icon" for="confirmation"><?= app_icon('lock', 14) ?><span>Confirmation</span></label>
            <input id="confirmation" name="confirmation" type="password" autocomplete="new-password"
                   minlength="8" maxlength="72" placeholder="Répétez le mot de passe" required
                   <?= isset($erreursListe['confirmation']) ? 'aria-invalid="true" aria-describedby="erreur-confirmation"' : '' ?>>
            <?php if (isset($erreursListe['confirmation'])) : ?>
                <span class="error" id="erreur-confirmation" role="alert"><?= app_e($erreursListe['confirmation']) ?></span>
            <?php endif; ?>
        </div>

        <?php if (isset($erreursListe['general'])) : ?>
            <div class="alert alert-error" role="alert">
                <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
                <div><?= app_e($erreursListe['general']) ?></div>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary btn-block" type="submit">
            <?= app_icon('key', 16) ?>
            <span>Changer le mot de passe</span>
        </button>
    </form>
<?php endif; ?>

<p class="auth-foot">
    <a href="<?= app_e($base_url) ?>connexion">Retour à la connexion</a>
</p>
<?php
$body = (string) ob_get_clean();

$this->render('auth', [
    'title' => 'Réinitialisation · Papeterie',
    'aside' => $aside,
    'body' => $body,
]);
