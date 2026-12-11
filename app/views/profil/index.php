<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array{id: int, nom: string, email: string, role: string, email_verifie: bool} $profil */
/** @var array{email: string, expire_le: string}|null $email_en_attente */
/** @var array{nom: string, email: string} $valeurs */
/** @var array<string, string> $erreurs */
/** @var array<string, string> $erreurs_mot_de_passe */
/** @var string|null $message */
/** @var string|null $erreur */

$profilListe = isset($profil) && is_array($profil) ? $profil : ['id' => 0, 'nom' => '', 'email' => '', 'role' => '', 'email_verifie' => true];
$valeursListe = isset($valeurs) && is_array($valeurs) ? $valeurs : ['nom' => '', 'email' => ''];
$erreursListe = isset($erreurs) && is_array($erreurs) ? $erreurs : [];
$erreursMdpListe = isset($erreurs_mot_de_passe) && is_array($erreurs_mot_de_passe) ? $erreurs_mot_de_passe : [];
$role = isset($profilListe['role']) && is_string($profilListe['role']) ? $profilListe['role'] : '';
$emailVerifie = isset($profilListe['email_verifie']) ? (bool) $profilListe['email_verifie'] : true;
$emailEnAttenteDonnees = isset($email_en_attente) && is_array($email_en_attente) ? $email_en_attente : null;
$nouvelleAdresse = $emailEnAttenteDonnees !== null && isset($emailEnAttenteDonnees['email']) && is_string($emailEnAttenteDonnees['email'])
    ? $emailEnAttenteDonnees['email']
    : '';
$expireNouvelleAdresse = $emailEnAttenteDonnees !== null && isset($emailEnAttenteDonnees['expire_le']) && is_string($emailEnAttenteDonnees['expire_le'])
    ? substr($emailEnAttenteDonnees['expire_le'], 0, 16)
    : '';

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Mon profil</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-desactiver-envoi]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var bouton = form.querySelector('button[type="submit"]');
                if (bouton) {
                    bouton.disabled = true;
                }
            });
        });
    });
</script>
<?php
$scripts = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Compte</p>
        <h1>Mon profil</h1>
        <p class="page-sub">Gérez vos informations personnelles et votre mot de passe.</p>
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

<?php if (!$emailVerifie) : ?>
    <div class="alert alert-warning" role="status" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div>
            Votre adresse e-mail n'est pas vérifiée : les actions d'écriture sont bloquées.
            <a href="<?= app_e($base_url) ?>verification-email">Gérer la vérification</a>.
        </div>
    </div>
<?php endif; ?>

<section class="card" style="margin-bottom: 20px;">
    <div class="card-body">
        <h2 class="label-icon">
            <?= app_icon('user', 16) ?>
            <span>Informations personnelles</span>
        </h2>
        <p class="hint" style="margin-bottom: 16px;">
            Rôle actuel : <span class="badge badge-role"><?= app_e($role) ?></span>
            <span class="hint">Le rôle est attribué par un administrateur et ne peut pas être modifié depuis cette page.</span>
        </p>

        <form class="form-stack" method="post" action="<?= app_e($base_url) ?>profil" data-desactiver-envoi>
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

            <div class="form-grid">
                <div class="field<?= isset($erreursListe['nom']) ? ' has-error' : '' ?>">
                    <label for="nom">Nom <span class="req" aria-hidden="true">*</span></label>
                    <input id="nom" name="nom" type="text" autocomplete="name" maxlength="100" required
                           value="<?= app_e($valeursListe['nom'] ?? '') ?>"
                           <?= isset($erreursListe['nom']) ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                    <?php if (isset($erreursListe['nom'])) : ?>
                        <span class="error" id="erreur-nom" role="alert"><?= app_e($erreursListe['nom']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['email']) ? ' has-error' : '' ?>">
                    <label for="email">E-mail <span class="req" aria-hidden="true">*</span></label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required
                           value="<?= app_e($valeursListe['email'] ?? '') ?>"
                           <?= isset($erreursListe['email']) ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
                    <span class="hint">Cet e-mail sert aussi à vous connecter. Le changer envoie un lien de confirmation à la nouvelle adresse.</span>
                    <?php if ($nouvelleAdresse !== '') : ?>
                        <span class="hint">
                            Changement en attente : <code><?= app_e($nouvelleAdresse) ?></code>
                            (lien valable jusqu'au <?= app_e($expireNouvelleAdresse) ?> UTC).
                            L'ancienne adresse reste active jusque-là.
                        </span>
                    <?php endif; ?>
                    <?php if (isset($erreursListe['email'])) : ?>
                        <span class="error" id="erreur-email" role="alert"><?= app_e($erreursListe['email']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (isset($erreursListe['general'])) : ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
                    <div><?= app_e($erreursListe['general']) ?></div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">
                    <?= app_icon('check', 16) ?>
                    <span>Enregistrer les modifications</span>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="card">
    <div class="card-body">
        <h2 class="label-icon">
            <?= app_icon('lock', 16) ?>
            <span>Changer le mot de passe</span>
        </h2>
        <p class="hint" style="margin-bottom: 16px;">
            Saisissez votre ancien mot de passe, puis le nouveau. 8 caractères minimum.
        </p>

        <form class="form-stack" method="post" action="<?= app_e($base_url) ?>profil/mot-de-passe" data-desactiver-envoi>
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

            <div class="field<?= isset($erreursMdpListe['ancien_mot_de_passe']) ? ' has-error' : '' ?>">
                <label for="ancien_mot_de_passe">Ancien mot de passe <span class="req" aria-hidden="true">*</span></label>
                <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password"
                       autocomplete="current-password" maxlength="72" required
                       <?= isset($erreursMdpListe['ancien_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="erreur-ancien-mot-de-passe"' : '' ?>>
                <?php if (isset($erreursMdpListe['ancien_mot_de_passe'])) : ?>
                    <span class="error" id="erreur-ancien-mot-de-passe" role="alert"><?= app_e($erreursMdpListe['ancien_mot_de_passe']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="field<?= isset($erreursMdpListe['nouveau_mot_de_passe']) ? ' has-error' : '' ?>">
                    <label for="nouveau_mot_de_passe">Nouveau mot de passe <span class="req" aria-hidden="true">*</span></label>
                    <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password"
                           autocomplete="new-password" minlength="8" maxlength="72" required
                           <?= isset($erreursMdpListe['nouveau_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="erreur-nouveau-mot-de-passe"' : '' ?>>
                    <?php if (isset($erreursMdpListe['nouveau_mot_de_passe'])) : ?>
                        <span class="error" id="erreur-nouveau-mot-de-passe" role="alert"><?= app_e($erreursMdpListe['nouveau_mot_de_passe']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursMdpListe['confirmation']) ? ' has-error' : '' ?>">
                    <label for="confirmation">Confirmation <span class="req" aria-hidden="true">*</span></label>
                    <input id="confirmation" name="confirmation" type="password"
                           autocomplete="new-password" minlength="8" maxlength="72" required
                           <?= isset($erreursMdpListe['confirmation']) ? 'aria-invalid="true" aria-describedby="erreur-confirmation"' : '' ?>>
                    <?php if (isset($erreursMdpListe['confirmation'])) : ?>
                        <span class="error" id="erreur-confirmation" role="alert"><?= app_e($erreursMdpListe['confirmation']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (isset($erreursMdpListe['general'])) : ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
                    <div><?= app_e($erreursMdpListe['general']) ?></div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">
                    <?= app_icon('key', 16) ?>
                    <span>Changer le mot de passe</span>
                </button>
            </div>
        </form>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Mon profil · Papeterie',
    'page' => 'profil',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
