<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $mode */
/** @var int|null $client_id */
/** @var array<string, string> $erreurs */
/** @var array<string, string> $valeurs */

$estModification = ($mode ?? 'creation') === 'modification';
$erreursListe = is_array($erreurs ?? null) ? $erreurs : [];
$valeursListe = is_array($valeurs ?? null) ? $valeurs : [];
$actionUrl = $estModification && isset($client_id)
    ? $base_url . 'clients/' . (int) $client_id . '/modifier'
    : $base_url . 'clients/creer';
$titre = $estModification ? 'Modifier le client' : 'Nouveau client';

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>clients">Clients</a>
<span class="sep">/</span>
<span class="current"><?= app_e($titre) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('formulaire-client');
        if (!form) { return; }
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Enregistrement…';
            }
        });
    });
</script>
<?php
$scripts = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Gestion</p>
        <h1><?= app_e($titre) ?></h1>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>clients">
            <?= app_icon('arrow-left', 16) ?>
            <span>Retour aux clients</span>
        </a>
    </div>
</div>

<section class="card">
    <div class="card-body">
        <form class="form-stack" id="formulaire-client" method="post" action="<?= app_e($actionUrl) ?>">
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

            <div class="form-grid">
                <div class="field<?= isset($erreursListe['nom']) ? ' has-error' : '' ?>">
                    <label for="nom">Nom <span class="req" aria-hidden="true">*</span></label>
                    <input id="nom" name="nom" type="text" maxlength="100" required
                           placeholder="Ex. Rakoto"
                           value="<?= app_e($valeursListe['nom'] ?? '') ?>"
                           <?= isset($erreursListe['nom']) ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                    <?php if (isset($erreursListe['nom'])) : ?>
                        <span class="error" id="erreur-nom" role="alert"><?= app_e($erreursListe['nom']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['prenom']) ? ' has-error' : '' ?>">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" type="text" maxlength="100"
                           placeholder="Ex. Jean"
                           value="<?= app_e($valeursListe['prenom'] ?? '') ?>"
                           <?= isset($erreursListe['prenom']) ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
                    <?php if (isset($erreursListe['prenom'])) : ?>
                        <span class="error" id="erreur-prenom" role="alert"><?= app_e($erreursListe['prenom']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['email']) ? ' has-error' : '' ?>">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" maxlength="254"
                           placeholder="Ex. jean.rakoto@exemple.mg"
                           value="<?= app_e($valeursListe['email'] ?? '') ?>"
                           <?= isset($erreursListe['email']) ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
                    <?php if (isset($erreursListe['email'])) : ?>
                        <span class="error" id="erreur-email" role="alert"><?= app_e($erreursListe['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['telephone']) ? ' has-error' : '' ?>">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" name="telephone" type="text" maxlength="30"
                           placeholder="Ex. 034 12 345 67"
                           value="<?= app_e($valeursListe['telephone'] ?? '') ?>"
                           <?= isset($erreursListe['telephone']) ? 'aria-invalid="true" aria-describedby="erreur-telephone"' : '' ?>>
                    <?php if (isset($erreursListe['telephone'])) : ?>
                        <span class="error" id="erreur-telephone" role="alert"><?= app_e($erreursListe['telephone']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field field-full<?= isset($erreursListe['adresse']) ? ' has-error' : '' ?>">
                    <label for="adresse">Adresse</label>
                    <textarea id="adresse" name="adresse" rows="3" maxlength="255"
                              placeholder="Adresse postale (facultative)"
                              <?= isset($erreursListe['adresse']) ? 'aria-invalid="true" aria-describedby="erreur-adresse"' : '' ?>><?= app_e($valeursListe['adresse'] ?? '') ?></textarea>
                    <?php if (isset($erreursListe['adresse'])) : ?>
                        <span class="error" id="erreur-adresse" role="alert"><?= app_e($erreursListe['adresse']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= app_e($base_url) ?>clients">Annuler</a>
                <button class="btn btn-primary" type="submit">
                    <?= app_icon('check', 16) ?>
                    <span><?= $estModification ? 'Enregistrer les modifications' : 'Créer le client' ?></span>
                </button>
            </div>
        </form>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => $titre . ' · Papeterie',
    'page' => 'clients',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
