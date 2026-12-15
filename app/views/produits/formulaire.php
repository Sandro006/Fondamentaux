<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $mode */
/** @var int|null $produit_id */
/** @var list<array{id: int, nom: string, description: string|null, nb_produits: int}> $categories */
/** @var array<int, string> $references_auto */
/** @var array<string, string> $erreurs */
/** @var array<string, string> $valeurs */

$estModification = ($mode ?? 'creation') === 'modification';
$listeCategories = isset($categories) && is_array($categories) ? $categories : [];
$referencesAuto = isset($references_auto) && is_array($references_auto) ? $references_auto : [];
$erreursListe = isset($erreurs) && is_array($erreurs) ? $erreurs : [];
$valeursListe = isset($valeurs) && is_array($valeurs) ? $valeurs : [];
$actionUrl = $estModification && isset($produit_id)
    ? $base_url . 'produits/' . (int) $produit_id . '/modifier'
    : $base_url . 'produits';
$titre = $estModification ? 'Modifier le produit' : 'Nouveau produit';

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>produits">Produits</a>
<span class="sep">/</span>
<span class="current"><?= app_e($titre) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('formulaire-produit');
        if (!form) { return; }
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Enregistrement…';
            }
        });

        // Creation only: preview the automatic reference for the chosen category.
        var categorie = document.getElementById('categorie_id');
        var reference = document.getElementById('reference');
        if (!categorie || !reference || !reference.readOnly) { return; }

        var majReference = function () {
            var option = categorie.options[categorie.selectedIndex];
            var valeur = option ? option.getAttribute('data-reference') : '';
            reference.value = valeur || '';
        };
        categorie.addEventListener('change', majReference);
        majReference();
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
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>produits">
            <?= app_icon('arrow-left', 16) ?>
            <span>Retour aux produits</span>
        </a>
    </div>
</div>

<section class="card">
    <div class="card-body">
        <form class="form-stack" id="formulaire-produit" method="post" action="<?= app_e($actionUrl) ?>">
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

            <div class="form-grid">
                <div class="field<?= isset($erreursListe['reference']) ? ' has-error' : '' ?>">
                    <label for="reference">Référence <?php if ($estModification) : ?><span class="req" aria-hidden="true">*</span><?php endif; ?></label>
                    <input id="reference" name="reference" type="text" maxlength="50"
                           <?= $estModification ? 'required' : 'readonly' ?>
                           placeholder="Ex. ECR-001"
                           value="<?= app_e($valeursListe['reference'] ?? '') ?>"
                           <?= isset($erreursListe['reference']) ? 'aria-invalid="true" aria-describedby="erreur-reference"' : '' ?>>
                    <span class="hint">
                        <?= $estModification
                            ? 'Convertie automatiquement en majuscules.'
                            : 'Générée automatiquement selon la catégorie choisie.' ?>
                    </span>
                    <?php if (isset($erreursListe['reference'])) : ?>
                        <span class="error" id="erreur-reference" role="alert"><?= app_e($erreursListe['reference']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['categorie_id']) ? ' has-error' : '' ?>">
                    <label class="label-icon" for="categorie_id">
                        <?= app_icon('tag', 14) ?>
                        <span>Catégorie <span class="req" aria-hidden="true">*</span></span>
                    </label>
                    <select id="categorie_id" name="categorie_id" required
                            <?= isset($erreursListe['categorie_id']) ? 'aria-invalid="true" aria-describedby="erreur-categorie"' : '' ?>>
                        <option value="">Choisir une catégorie…</option>
                        <?php foreach ($listeCategories as $cat) : ?>
                            <option value="<?= app_e((string) $cat['id']) ?>"
                                    data-reference="<?= app_e($referencesAuto[$cat['id']] ?? '') ?>"
                                    <?= ($valeursListe['categorie_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                                <?= app_e($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreursListe['categorie_id'])) : ?>
                        <span class="error" id="erreur-categorie" role="alert"><?= app_e($erreursListe['categorie_id']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="field<?= isset($erreursListe['nom']) ? ' has-error' : '' ?>">
                <label class="label-icon" for="nom">
                    <?= app_icon('products', 14) ?>
                    <span>Nom du produit <span class="req" aria-hidden="true">*</span></span>
                </label>
                <input id="nom" name="nom" type="text" maxlength="150" required
                       placeholder="Ex. Stylo bille bleu"
                       value="<?= app_e($valeursListe['nom'] ?? '') ?>"
                       <?= isset($erreursListe['nom']) ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                <?php if (isset($erreursListe['nom'])) : ?>
                    <span class="error" id="erreur-nom" role="alert"><?= app_e($erreursListe['nom']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($erreursListe['description']) ? ' has-error' : '' ?>">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="500"
                          placeholder="Conditionnement, format, précisions…"
                          <?= isset($erreursListe['description']) ? 'aria-invalid="true" aria-describedby="erreur-description"' : '' ?>><?= app_e($valeursListe['description'] ?? '') ?></textarea>
                <?php if (isset($erreursListe['description'])) : ?>
                    <span class="error" id="erreur-description" role="alert"><?= app_e($erreursListe['description']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grid-3">
                <div class="field<?= isset($erreursListe['prix_unitaire']) ? ' has-error' : '' ?>">
                    <label for="prix_unitaire">Prix unitaire (Ar) <span class="req" aria-hidden="true">*</span></label>
                    <input id="prix_unitaire" name="prix_unitaire" type="text" inputmode="decimal" required
                           placeholder="Ex. 1 500,50"
                           value="<?= app_e($valeursListe['prix_unitaire'] ?? '') ?>"
                           <?= isset($erreursListe['prix_unitaire']) ? 'aria-invalid="true" aria-describedby="erreur-prix"' : '' ?>>
                    <?php if (isset($erreursListe['prix_unitaire'])) : ?>
                        <span class="error" id="erreur-prix" role="alert"><?= app_e($erreursListe['prix_unitaire']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['stock']) ? ' has-error' : '' ?>">
                    <label for="stock">Stock <span class="req" aria-hidden="true">*</span></label>
                    <input id="stock" name="stock" type="number" min="0" step="1" required
                           value="<?= app_e($valeursListe['stock'] ?? '0') ?>"
                           <?= isset($erreursListe['stock']) ? 'aria-invalid="true" aria-describedby="erreur-stock"' : '' ?>>
                    <?php if (isset($erreursListe['stock'])) : ?>
                        <span class="error" id="erreur-stock" role="alert"><?= app_e($erreursListe['stock']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($erreursListe['seuil_alerte']) ? ' has-error' : '' ?>">
                    <label for="seuil_alerte">Seuil d'alerte <span class="req" aria-hidden="true">*</span></label>
                    <input id="seuil_alerte" name="seuil_alerte" type="number" min="0" step="1" required
                           value="<?= app_e($valeursListe['seuil_alerte'] ?? '5') ?>"
                           <?= isset($erreursListe['seuil_alerte']) ? 'aria-invalid="true" aria-describedby="erreur-seuil"' : '' ?>>
                    <?php if (isset($erreursListe['seuil_alerte'])) : ?>
                        <span class="error" id="erreur-seuil" role="alert"><?= app_e($erreursListe['seuil_alerte']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= app_e($base_url) ?>produits">Annuler</a>
                <button class="btn btn-primary" type="submit">
                    <?= app_icon('check', 16) ?>
                    <span><?= $estModification ? 'Enregistrer les modifications' : 'Créer le produit' ?></span>
                </button>
            </div>
        </form>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => $titre . ' · Papeterie',
    'page' => 'produits',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
