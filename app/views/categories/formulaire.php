<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $mode */
/** @var int|null $categorie_id */
/** @var array<string, string> $erreurs */
/** @var array<string, string> $valeurs */

$estModification = ($mode ?? 'creation') === 'modification';
$erreursListe = isset($erreurs) && is_array($erreurs) ? $erreurs : [];
$valeursListe = isset($valeurs) && is_array($valeurs) ? $valeurs : [];
$actionUrl = $estModification && isset($categorie_id)
    ? $base_url . 'categories/' . (int) $categorie_id . '/modifier'
    : $base_url . 'categories';
$titre = $estModification ? 'Modifier la catégorie' : 'Nouvelle catégorie';

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>categories">Catégories</a>
<span class="sep">/</span>
<span class="current"><?= app_e($titre) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('formulaire-categorie');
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
        <p class="eyebrow">Catalogue</p>
        <h1><?= app_e($titre) ?></h1>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>categories">
            <?= app_icon('arrow-left', 16) ?>
            <span>Retour aux catégories</span>
        </a>
    </div>
</div>

<section class="card">
    <div class="card-body">
        <form class="form-stack" id="formulaire-categorie" method="post" action="<?= app_e($actionUrl) ?>">
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

            <div class="field<?= isset($erreursListe['nom']) ? ' has-error' : '' ?>">
                <label class="label-icon" for="nom">
                    <?= app_icon('tag', 14) ?>
                    <span>Nom de la catégorie <span class="req" aria-hidden="true">*</span></span>
                </label>
                <input id="nom" name="nom" type="text" maxlength="100" required
                       placeholder="Ex. Écriture"
                       value="<?= app_e($valeursListe['nom'] ?? '') ?>"
                       <?= isset($erreursListe['nom']) ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                <?php if (isset($erreursListe['nom'])) : ?>
                    <span class="error" id="erreur-nom" role="alert"><?= app_e($erreursListe['nom']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($erreursListe['description']) ? ' has-error' : '' ?>">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="255"
                          placeholder="Description facultative (255 caractères maximum)"
                          <?= isset($erreursListe['description']) ? 'aria-invalid="true" aria-describedby="erreur-description"' : '' ?>><?= app_e($valeursListe['description'] ?? '') ?></textarea>
                <?php if (isset($erreursListe['description'])) : ?>
                    <span class="error" id="erreur-description" role="alert"><?= app_e($erreursListe['description']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= app_e($base_url) ?>categories">Annuler</a>
                <button class="btn btn-primary" type="submit">
                    <?= app_icon('check', 16) ?>
                    <span><?= $estModification ? 'Enregistrer les modifications' : 'Créer la catégorie' ?></span>
                </button>
            </div>
        </form>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => $titre . ' · Papeterie',
    'page' => 'categories',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
