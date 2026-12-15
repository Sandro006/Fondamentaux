<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id: int, nom: string, description: string|null, nb_produits: int}> $categories */
/** @var bool $peut_gerer */
/** @var string|null $message */
/** @var string|null $erreur */

$listeCategories = isset($categories) && is_array($categories) ? $categories : [];
$peutGerer = !empty($peut_gerer);

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>produits">Produits</a>
<span class="sep">/</span>
<span class="current">Catégories</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-delete-category').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var nom = form.getAttribute('data-nom') || 'cette catégorie';
                if (!window.confirm('Supprimer définitivement la catégorie « ' + nom + ' » ?')) {
                    event.preventDefault();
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
        <p class="eyebrow">Catalogue</p>
        <h1>Catégories</h1>
        <p class="page-sub"><?= count($listeCategories) ?> catégorie(s) enregistrée(s).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>produits">
            <?= app_icon('products', 16) ?>
            <span>Voir les produits</span>
        </a>
        <?php if ($peutGerer) : ?>
            <a class="btn btn-primary" href="<?= app_e($base_url) ?>categories/nouveau">
                <?= app_icon('plus', 16) ?>
                <span>Nouvelle catégorie</span>
            </a>
        <?php endif; ?>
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
    <div class="card-head">
        <h2 class="card-title-icon"><?= app_icon('tag', 18) ?><span>Liste des catégories</span></h2>
        <span class="muted"><?= count($listeCategories) ?> élément(s)</span>
    </div>
    <?php if ($listeCategories === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('tag', 24) ?></span>
                <h3>Aucune catégorie</h3>
                <p>Créez une première catégorie pour organiser le catalogue.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Description</th>
                        <th class="num">Produits actifs</th>
                        <?php if ($peutGerer) : ?>
                            <th></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listeCategories as $categorie) : ?>
                        <tr>
                            <td><strong><?= app_e($categorie['nom']) ?></strong></td>
                            <td class="muted"><?= app_e($categorie['description'] ?? '—') ?></td>
                            <td class="num"><span class="badge badge-plain"><?= app_e((string) $categorie['nb_produits']) ?></span></td>
                            <?php if ($peutGerer) : ?>
                                <td class="row-actions">
                                    <a class="btn-link" href="<?= app_e($base_url) ?>categories/<?= app_e((string) $categorie['id']) ?>/modifier">
                                        <?= app_icon('edit', 14) ?>
                                        <span>Modifier</span>
                                    </a>
                                    <form class="inline-form js-delete-category"
                                          method="post"
                                          action="<?= app_e($base_url) ?>categories/<?= app_e((string) $categorie['id']) ?>/supprimer"
                                          data-nom="<?= app_e($categorie['nom']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="danger">
                                            <?= app_icon('trash', 14) ?>
                                            <span>Supprimer</span>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Catégories · Papeterie',
    'page' => 'categories',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
