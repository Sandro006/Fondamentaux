<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array{total_produits: int, en_alerte: int, en_rupture: int, total_unites: int} $resume */
/** @var list<array{id: int, categorie_id: int, categorie_nom: string, reference: string, nom: string, description: string|null, prix_unitaire: float, stock: int, seuil_alerte: int}> $produits */
/** @var list<array{id: int, nom: string, description: string|null, nb_produits: int}> $categories */
/** @var array{q: string, categorie: int, alerte: bool, tri: string} $filtres */
/** @var array{page: int, total: int, total_pages: int} $pagination */
/** @var string|null $message */
/** @var string|null $avertissement */
/** @var string|null $erreur */

$resumeStock = isset($resume) && is_array($resume)
    ? $resume
    : ['total_produits' => 0, 'en_alerte' => 0, 'en_rupture' => 0, 'total_unites' => 0];
$listeProduits = isset($produits) && is_array($produits) ? $produits : [];
$listeCategories = isset($categories) && is_array($categories) ? $categories : [];
$filtresActifs = isset($filtres) && is_array($filtres)
    ? $filtres
    : ['q' => '', 'categorie' => 0, 'alerte' => false, 'tri' => 'stock_asc'];
$pag = isset($pagination) && is_array($pagination)
    ? $pagination
    : ['page' => 1, 'total' => 0, 'total_pages' => 1];

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Stock</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-stock-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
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
        <p class="eyebrow">Inventaire · Gestionnaire</p>
        <h1>Gestion du stock</h1>
        <p class="page-sub">Suivi des niveaux, seuils d'alerte et ajustements transactionnels.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>produits">
            <?= app_icon('products', 16) ?>
            <span>Catalogue produits</span>
        </a>
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>produits/nouveau">
            <?= app_icon('plus', 16) ?>
            <span>Nouveau produit</span>
        </a>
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

<section class="stats" aria-label="Synthèse du stock">
    <article class="card stat">
        <div class="stat-label"><?= app_icon('products', 14) ?><span>Produits actifs</span></div>
        <div class="stat-value"><?= app_e((string) $resumeStock['total_produits']) ?></div>
        <div class="stat-meta">Références suivies</div>
    </article>
    <article class="card stat">
        <div class="stat-label"><?= app_icon('inbox', 14) ?><span>Unités en stock</span></div>
        <div class="stat-value"><?= app_e(number_format((int) $resumeStock['total_unites'], 0, ',', ' ')) ?></div>
        <div class="stat-meta">Quantité totale disponible</div>
    </article>
    <article class="card stat stat-accent">
        <div class="stat-label"><?= app_icon('alert-triangle', 14) ?><span>Stock bas</span></div>
        <div class="stat-value"><?= app_e((string) $resumeStock['en_alerte']) ?></div>
        <div class="stat-meta">Sous le seuil d'alerte</div>
    </article>
    <article class="card stat stat-accent">
        <div class="stat-label"><?= app_icon('alert', 14) ?><span>Rupture</span></div>
        <div class="stat-value"><?= app_e((string) $resumeStock['en_rupture']) ?></div>
        <div class="stat-meta">Stock égal à zéro</div>
    </article>
</section>

<section class="card" style="margin-top: 18px;">
    <form class="toolbar" method="get" action="<?= app_e($base_url) ?>stock">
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
                    <?= app_e($cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="tri" class="select" aria-label="Trier le stock">
            <option value="stock_asc" <?= $filtresActifs['tri'] === 'stock_asc' ? 'selected' : '' ?>>Stock croissant</option>
            <option value="stock_desc" <?= $filtresActifs['tri'] === 'stock_desc' ? 'selected' : '' ?>>Stock décroissant</option>
            <option value="nom_asc" <?= $filtresActifs['tri'] === 'nom_asc' ? 'selected' : '' ?>>Nom (A → Z)</option>
            <option value="reference_asc" <?= $filtresActifs['tri'] === 'reference_asc' ? 'selected' : '' ?>>Référence</option>
        </select>

        <label class="check-row">
            <input type="checkbox" name="alerte" value="1" <?= !empty($filtresActifs['alerte']) ? 'checked' : '' ?>>
            <span>En alerte uniquement</span>
        </label>

        <button class="btn btn-secondary btn-sm" type="submit">
            <?= app_icon('search', 14) ?>
            <span>Filtrer</span>
        </button>

        <?php if ($filtresActifs['q'] !== '' || $filtresActifs['categorie'] > 0 || !empty($filtresActifs['alerte'])) : ?>
            <a class="chip" href="<?= app_e($base_url) ?>stock">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if ($listeProduits === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('inbox', 24) ?></span>
                <h3>Aucun produit en stock</h3>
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
                        <th class="num">Stock</th>
                        <th class="num">Seuil</th>
                        <th>État</th>
                        <th>Ajustement rapide</th>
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
                            <td><strong><?= app_e($produit['nom']) ?></strong></td>
                            <td><?= app_e($produit['categorie_nom']) ?></td>
                            <td class="num"><strong><?= app_e((string) $produit['stock']) ?></strong></td>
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
                            <td>
                                <form class="stock-adjust-form js-stock-form"
                                      method="post"
                                      action="<?= app_e($base_url) ?>stock/<?= app_e((string) $produit['id']) ?>/ajuster">
                                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                    <select name="operation" class="select stock-select" aria-label="Opération sur <?= app_e($produit['nom']) ?>">
                                        <option value="entree">+ Entrée</option>
                                        <option value="sortie">- Sortie</option>
                                        <option value="definir">= Inventaire</option>
                                    </select>
                                    <input type="number" name="quantite" min="0" step="1" value="1" required
                                           class="stock-input" aria-label="Quantité">
                                    <input type="number" name="seuil_alerte" min="0" step="1"
                                           value="<?= app_e((string) $produit['seuil_alerte']) ?>"
                                           class="stock-input" aria-label="Seuil d'alerte" title="Seuil d'alerte">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <?= app_icon('check', 14) ?>
                                        <span>Valider</span>
                                    </button>
                                </form>
                            </td>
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
                            'tri' => $filtresActifs['tri'] !== 'stock_asc' ? $filtresActifs['tri'] : null,
                            'page' => $p > 1 ? $p : null,
                        ], static function ($v): bool {
                            return $v !== null;
                        }));
                        $url = $base_url . 'stock' . ($qs !== '' ? '?' . $qs : '');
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
    'title' => 'Gestion du stock · Papeterie',
    'page' => 'stock',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
