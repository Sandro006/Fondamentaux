<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id: int, categorie_id: int, categorie_nom: string, reference: string, nom: string, description: string|null, prix_unitaire: float, stock: int, seuil_alerte: int}> $produits */
/** @var list<array{id: int, nom: string, description: string|null, nb_produits: int}> $categories */
/** @var array{q: string, categorie: int, alerte: bool, tri: string} $filtres */
/** @var array{page: int, total: int, total_pages: int} $pagination */
/** @var bool $peut_gerer */
/** @var string|null $message */
/** @var string|null $avertissement */
/** @var string|null $erreur */

$listeProduits = isset($produits) && is_array($produits) ? $produits : [];
$listeCategories = isset($categories) && is_array($categories) ? $categories : [];
$filtresActifs = isset($filtres) && is_array($filtres) ? $filtres : ['q' => '', 'categorie' => 0, 'alerte' => false, 'tri' => 'nom_asc'];
$pag = isset($pagination) && is_array($pagination) ? $pagination : ['page' => 1, 'total' => 0, 'total_pages' => 1];
$peutGerer = !empty($peut_gerer);

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Produits</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-delete-product').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var nom = form.getAttribute('data-nom') || 'ce produit';
                if (!window.confirm('Supprimer le produit « ' + nom + ' » ?')) {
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
        <h1>Produits</h1>
        <p class="page-sub"><?= app_e((string) $pag['total']) ?> produit(s) trouvé(s).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>categories">
            <?= app_icon('tag', 16) ?>
            <span>Gérer les catégories</span>
        </a>
        <?php if ($peutGerer) : ?>
            <a class="btn btn-primary" href="<?= app_e($base_url) ?>produits/nouveau">
                <?= app_icon('plus', 16) ?>
                <span>Nouveau produit</span>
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

<?php if (isset($avertissement) && is_string($avertissement) && $avertissement !== '') : ?>
    <div class="alert alert-warning" role="status" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert-triangle', 13) ?></span>
        <div><?= app_e($avertissement) ?></div>
    </div>
<?php endif; ?>

<?php if (isset($erreur) && is_string($erreur) && $erreur !== '') : ?>
    <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div><?= app_e($erreur) ?></div>
    </div>
<?php endif; ?>

<section class="card">
    <form class="toolbar" method="get" action="<?= app_e($base_url) ?>produits">
        <div class="search">
            <label class="sr-only" for="q">Rechercher un produit</label>
            <input id="q" name="q" type="search"
                   placeholder="Rechercher une référence ou un nom…"
                   value="<?= app_e($filtresActifs['q']) ?>">
        </div>

        <label class="toolbar-label" for="categorie">Catégorie</label>
        <select id="categorie" name="categorie" class="select">
            <option value="0">Toutes</option>
            <?php foreach ($listeCategories as $cat) : ?>
                <option value="<?= app_e((string) $cat['id']) ?>"
                        <?= (int) $filtresActifs['categorie'] === $cat['id'] ? 'selected' : '' ?>>
                    <?= app_e($cat['nom']) ?> (<?= app_e((string) $cat['nb_produits']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <select name="tri" class="select" aria-label="Trier les produits">
            <option value="nom_asc" <?= $filtresActifs['tri'] === 'nom_asc' ? 'selected' : '' ?>>Nom (A → Z)</option>
            <option value="nom_desc" <?= $filtresActifs['tri'] === 'nom_desc' ? 'selected' : '' ?>>Nom (Z → A)</option>
            <option value="reference_asc" <?= $filtresActifs['tri'] === 'reference_asc' ? 'selected' : '' ?>>Référence</option>
            <option value="prix_asc" <?= $filtresActifs['tri'] === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
            <option value="prix_desc" <?= $filtresActifs['tri'] === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
            <option value="stock_asc" <?= $filtresActifs['tri'] === 'stock_asc' ? 'selected' : '' ?>>Stock croissant</option>
        </select>

        <label class="check-row">
            <input type="checkbox" name="alerte" value="1" <?= !empty($filtresActifs['alerte']) ? 'checked' : '' ?>>
            <span>En alerte uniquement</span>
        </label>

        <?php if ($peutGerer) : ?>
            <label class="check-row">
                <input type="checkbox" name="supprimees" value="1" <?= !empty($filtresActifs['supprimees']) ? 'checked' : '' ?>>
                <span>Inclure supprimés</span>
            </label>
        <?php endif; ?>

        <button class="btn btn-secondary btn-sm" type="submit">
            <?= app_icon('search', 14) ?>
            <span>Filtrer</span>
        </button>

        <?php if ($filtresActifs['q'] !== '' || $filtresActifs['categorie'] > 0 || !empty($filtresActifs['alerte']) || !empty($filtresActifs['supprimees'])) : ?>
            <a class="chip" href="<?= app_e($base_url) ?>produits">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if ($listeProduits === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('products', 24) ?></span>
                <h3>Aucun produit</h3>
                <p>Aucun produit actif ne correspond à ces critères.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th class="num">Prix</th>
                        <th class="num">Stock</th>
                        <th class="num">Seuil</th>
                        <th>État</th>
                        <?php if ($peutGerer) : ?>
                            <th></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listeProduits as $produit) : ?>
                        <?php
                        $enRupture = $produit['stock'] === 0;
                        $enAlerte = $produit['stock'] <= $produit['seuil_alerte'];
                        ?>
                        <tr>
                            <td class="mono"><?= app_e($produit['reference']) ?></td>
                            <td>
                                <div class="cell-main">
                                    <strong><?= app_e($produit['nom']) ?></strong>
                                    <?php if (!empty($produit['supprime_le'])) : ?>
                                        <span class="badge badge-danger">Supprimé</span>
                                    <?php endif; ?>
                                    <?php if (!empty($produit['description'])) : ?>
                                        <small><?= app_e($produit['description']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= app_e($produit['categorie_nom']) ?></td>
                            <td class="num"><?= app_e(number_format($produit['prix_unitaire'], 0, ',', ' ')) ?> Ar</td>
                            <td class="num"><?= app_e((string) $produit['stock']) ?></td>
                            <td class="num muted"><?= app_e((string) $produit['seuil_alerte']) ?></td>
                            <td>
                                <?php if ($enRupture) : ?>
                                    <span class="badge badge-danger">Rupture</span>
                                <?php elseif ($enAlerte) : ?>
                                    <span class="badge badge-warning">Stock bas</span>
                                <?php else : ?>
                                    <span class="badge badge-success">Disponible</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($peutGerer) : ?>
                                <td class="row-actions">
                                    <?php if (!empty($produit['supprime_le'])) : ?>
                                        <form class="inline-form"
                                              method="post"
                                              action="<?= app_e($base_url) ?>produits/<?= app_e((string) $produit['id']) ?>/restaurer">
                                            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                            <button type="submit" class="btn-link">
                                                <span>Restaurer</span>
                                            </button>
                                        </form>
                                    <?php else : ?>
                                        <a class="btn-link" href="<?= app_e($base_url) ?>produits/<?= app_e((string) $produit['id']) ?>/modifier">
                                            <?= app_icon('edit', 14) ?>
                                            <span>Modifier</span>
                                        </a>
                                        <form class="inline-form js-delete-product"
                                              method="post"
                                              action="<?= app_e($base_url) ?>produits/<?= app_e((string) $produit['id']) ?>/supprimer"
                                              data-nom="<?= app_e($produit['nom']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                            <button type="submit" class="danger">
                                                <?= app_icon('trash', 14) ?>
                                                <span>Supprimer</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pag['total_pages'] > 1) : ?>
            <div class="pagination">
                <span class="muted">Page <?= app_e((string) $pag['page']) ?> / <?= app_e((string) $pag['total_pages']) ?></span>
                <div class="pagination-links">
                    <?php for ($p = 1; $p <= $pag['total_pages']; $p++) : ?>
                        <?php
                        $qs = http_build_query(array_filter([
                            'q' => $filtresActifs['q'] !== '' ? $filtresActifs['q'] : null,
                            'categorie' => $filtresActifs['categorie'] > 0 ? $filtresActifs['categorie'] : null,
                            'alerte' => !empty($filtresActifs['alerte']) ? '1' : null,
                            'tri' => $filtresActifs['tri'] !== 'nom_asc' ? $filtresActifs['tri'] : null,
                            'page' => $p > 1 ? $p : null,
                        ], static function ($v): bool {
                            return $v !== null;
                        }));
                        $url = $base_url . 'produits' . ($qs !== '' ? '?' . $qs : '');
                        ?>
                        <a class="chip<?= $p === $pag['page'] ? ' is-active' : '' ?>" href="<?= app_e($url) ?>">
                            <?= app_e((string) $p) ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Produits · Papeterie',
    'page' => 'produits',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
