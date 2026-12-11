<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,adresse:?string,cree_le:string,supprime_le:?string,nb_commandes:int}> $clients */
/** @var array{q: string, commandes: string, supprimees?: string, tri: string} $filtres */
/** @var array{page: int, total: int, total_pages: int} $pagination */
/** @var string|null $message */
/** @var string|null $erreur */

$liste = isset($clients) && is_array($clients) ? $clients : [];
$filtresActifs = isset($filtres) && is_array($filtres) ? $filtres : ['q' => '', 'commandes' => '', 'supprimees' => '', 'tri' => 'nom_asc'];
$pag = isset($pagination) && is_array($pagination) ? $pagination : ['page' => 1, 'total' => count($liste), 'total_pages' => 1];

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Clients</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-delete-client').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var nom = form.getAttribute('data-nom') || 'ce client';
                if (!window.confirm('Supprimer le client « ' + nom + ' » ?')) {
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
        <p class="eyebrow">Gestion</p>
        <h1>Clients</h1>
        <p class="page-sub"><?= app_e((string) $pag['total']) ?> client(s) trouvé(s).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>clients/creer">
            <?= app_icon('plus', 16) ?>
            <span>Nouveau client</span>
        </a>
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
    <form class="toolbar" method="get" action="<?= app_e($base_url) ?>clients">
        <div class="search">
            <label class="sr-only" for="q">Rechercher un client</label>
            <input id="q" name="q" type="search"
                   placeholder="Rechercher un nom, prénom, e-mail ou téléphone…"
                   value="<?= app_e($filtresActifs['q']) ?>">
        </div>

        <label class="toolbar-label" for="commandes">Commandes</label>
        <select id="commandes" name="commandes" class="select">
            <option value="">Tous</option>
            <option value="avec" <?= $filtresActifs['commandes'] === 'avec' ? 'selected' : '' ?>>Avec commandes</option>
            <option value="sans" <?= $filtresActifs['commandes'] === 'sans' ? 'selected' : '' ?>>Sans commande</option>
        </select>

        <select name="tri" class="select" aria-label="Trier les clients">
            <option value="nom_asc" <?= $filtresActifs['tri'] === 'nom_asc' ? 'selected' : '' ?>>Nom (A → Z)</option>
            <option value="nom_desc" <?= $filtresActifs['tri'] === 'nom_desc' ? 'selected' : '' ?>>Nom (Z → A)</option>
            <option value="date_desc" <?= $filtresActifs['tri'] === 'date_desc' ? 'selected' : '' ?>>Plus récents</option>
            <option value="date_asc" <?= $filtresActifs['tri'] === 'date_asc' ? 'selected' : '' ?>>Plus anciens</option>
            <option value="commandes_desc" <?= $filtresActifs['tri'] === 'commandes_desc' ? 'selected' : '' ?>>Plus de commandes</option>
        </select>

        <label class="check-row">
            <input type="checkbox" name="supprimees" value="1" <?= !empty($filtresActifs['supprimees']) ? 'checked' : '' ?>>
            <span>Inclure supprimés</span>
        </label>

        <button class="btn btn-secondary btn-sm" type="submit">
            <?= app_icon('search', 14) ?>
            <span>Filtrer</span>
        </button>

        <?php if ($filtresActifs['q'] !== '' || $filtresActifs['commandes'] !== '' || !empty($filtresActifs['supprimees']) || $filtresActifs['tri'] !== 'nom_asc') : ?>
            <a class="chip" href="<?= app_e($base_url) ?>clients">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if ($liste === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('clients', 24) ?></span>
                <h3>Aucun client</h3>
                <p>Aucun client actif ne correspond à ces critères.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>E-mail</th>
                        <th>Téléphone</th>
                        <th class="num">Commandes</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($liste as $c) : ?>
                        <?php
                        $nomComplet = trim($c['nom'] . ($c['prenom'] !== null && $c['prenom'] !== '' ? ' ' . $c['prenom'] : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <a href="<?= app_e($base_url) ?>clients/<?= app_e((string) $c['id']) ?>">
                                        <strong><?= app_e($nomComplet) ?></strong>
                                    </a>
                                    <?php if ($c['supprime_le'] !== null) : ?>
                                        <span class="badge badge-danger">Supprimé</span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['adresse'])) : ?>
                                        <small><?= app_e($c['adresse']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= app_e($c['email'] ?? '—') ?></td>
                            <td><?= app_e($c['telephone'] ?? '—') ?></td>
                            <td class="num">
                                <span class="badge <?= $c['nb_commandes'] > 0 ? 'badge-success' : 'badge-plain' ?>">
                                    <?= app_e((string) $c['nb_commandes']) ?>
                                </span>
                            </td>
                            <td class="row-actions">
                                <?php if ($c['supprime_le'] !== null) : ?>
                                    <form class="inline-form"
                                          method="post"
                                          action="<?= app_e($base_url) ?>clients/<?= app_e((string) $c['id']) ?>/restaurer">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn-link">
                                            <span>Restaurer</span>
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <a class="btn-link" href="<?= app_e($base_url) ?>clients/<?= app_e((string) $c['id']) ?>">
                                        <span>Détails</span>
                                    </a>
                                    <a class="btn-link" href="<?= app_e($base_url) ?>clients/<?= app_e((string) $c['id']) ?>/modifier">
                                        <?= app_icon('edit', 14) ?>
                                        <span>Modifier</span>
                                    </a>
                                    <form class="inline-form js-delete-client"
                                          method="post"
                                          action="<?= app_e($base_url) ?>clients/<?= app_e((string) $c['id']) ?>/supprimer"
                                          data-nom="<?= app_e($nomComplet) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="danger">
                                            <?= app_icon('trash', 14) ?>
                                            <span>Supprimer</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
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
                            'commandes' => $filtresActifs['commandes'] !== '' ? $filtresActifs['commandes'] : null,
                            'tri' => $filtresActifs['tri'] !== 'nom_asc' ? $filtresActifs['tri'] : null,
                            'page' => $p > 1 ? $p : null,
                        ], static function ($v): bool {
                            return $v !== null;
                        }));
                        $url = $base_url . 'clients' . ($qs !== '' ? '?' . $qs : '');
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
    'title' => 'Clients · Papeterie',
    'page' => 'clients',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
