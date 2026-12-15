<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array<string, string> $erreurs */
/** @var array<string, string> $valeurs */

$erreursListe = isset($erreurs) && is_array($erreurs) ? $erreurs : [];
$valeursListe = isset($valeurs) && is_array($valeurs) ? $valeurs : [];

ob_start();
?>
<h2>Rejoignez l'équipe de la papeterie.</h2>
<p>Un compte suffit pour saisir les clients et les commandes du comptoir.</p>
<ul class="auth-points">
    <li>Inscription en une minute</li>
    <li>Rôle employé attribué automatiquement</li>
    <li>Vos droits évoluent ensuite avec votre responsable</li>
</ul>
<?php
$aside = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var formulaire = document.getElementById('formulaire-inscription');
        if (!formulaire) { return; }
        formulaire.addEventListener('submit', function () {
            var bouton = formulaire.querySelector('button[type="submit"]');
            if (bouton) {
                bouton.disabled = true;
                bouton.textContent = 'Inscription en cours…';
            }
        });
    });
</script>
<?php
$head = (string) ob_get_clean();

ob_start();
?>
<div class="auth-head">
    <h1>Créer un compte</h1>
    <p>Quelques informations et vous pourrez saisir vos premières commandes.</p>
</div>

<form class="auth-form" id="formulaire-inscription" method="post" action="<?= app_e($base_url) ?>inscription">
    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

    <div class="field<?= isset($erreursListe['nom']) ? ' has-error' : '' ?>">
        <label class="label-icon" for="nom"><?= app_icon('user', 14) ?><span>Nom complet <span class="req" aria-hidden="true">*</span></span></label>
        <input id="nom" name="nom" type="text" autocomplete="name"
               placeholder="Ex. Lala Caisse" value="<?= app_e($valeursListe['nom'] ?? '') ?>"
               maxlength="100" required
               <?= isset($erreursListe['nom']) ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
        <?php if (isset($erreursListe['nom'])) : ?>
            <span class="error" id="erreur-nom" role="alert"><?= app_e($erreursListe['nom']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field<?= isset($erreursListe['email']) ? ' has-error' : '' ?>">
        <label class="label-icon" for="email"><?= app_icon('mail', 14) ?><span>E-mail <span class="req" aria-hidden="true">*</span></span></label>
        <input id="email" name="email" type="email" autocomplete="email"
               placeholder="vous@papeterie.test" value="<?= app_e($valeursListe['email'] ?? '') ?>"
               maxlength="254" required
               <?= isset($erreursListe['email']) ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
        <span class="hint">Cet e-mail servira à vous connecter.</span>
        <?php if (isset($erreursListe['email'])) : ?>
            <span class="error" id="erreur-email" role="alert"><?= app_e($erreursListe['email']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field<?= isset($erreursListe['mot_de_passe']) ? ' has-error' : '' ?>">
        <label class="label-icon" for="mot_de_passe"><?= app_icon('lock', 14) ?><span>Mot de passe <span class="req" aria-hidden="true">*</span></span></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password"
               placeholder="8 caractères minimum" minlength="8" maxlength="72" required
               <?= isset($erreursListe['mot_de_passe']) ? 'aria-invalid="true" aria-describedby="erreur-mot-de-passe"' : '' ?>>
        <span class="hint">8 caractères minimum. Une phrase longue est plus sûre qu'un mot court.</span>
        <?php if (isset($erreursListe['mot_de_passe'])) : ?>
            <span class="error" id="erreur-mot-de-passe" role="alert"><?= app_e($erreursListe['mot_de_passe']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field<?= isset($erreursListe['confirmation']) ? ' has-error' : '' ?>">
        <label class="label-icon" for="confirmation"><?= app_icon('lock', 14) ?><span>Confirmation <span class="req" aria-hidden="true">*</span></span></label>
        <input id="confirmation" name="confirmation" type="password" autocomplete="new-password"
               placeholder="Répétez le mot de passe" minlength="8" maxlength="72" required
               <?= isset($erreursListe['confirmation']) ? 'aria-invalid="true" aria-describedby="erreur-confirmation"' : '' ?>>
        <?php if (isset($erreursListe['confirmation'])) : ?>
            <span class="error" id="erreur-confirmation" role="alert"><?= app_e($erreursListe['confirmation']) ?></span>
        <?php endif; ?>
    </div>

    <button class="btn btn-primary btn-block" type="submit">
        <?= app_icon('user-plus', 16) ?>
        <span>S'inscrire</span>
    </button>
</form>

<p class="auth-foot">Déjà un compte ? <a href="<?= app_e($base_url) ?>connexion">Se connecter</a></p>
<?php
$body = (string) ob_get_clean();

$this->render('auth', [
    'title' => 'Inscription · Papeterie',
    'head' => $head,
    'aside' => $aside,
    'body' => $body,
]);
