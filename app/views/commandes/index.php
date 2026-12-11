<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id:int,client_id:int,client_nom:string,client_prenom:?string,utilisateur_id:?int,utilisateur_nom:?string,statut_id:int,statut:string,date_commande:string,note:?string,supprime_le:?string,nb_articles:int,total:float}> $commandes */
/** @var list<array{id:int,libelle:string}> $statuts */
/** @var array{q:string,statut_id:string,date_debut:string,date_fin:string,supprimees:string,tri:string} $filtres */
/** @var array{page:int,total:int,total_pages:int} $pagination */
/** @var bool $peut_gerer */
/** @var string|null $message */
/** @var string|null $erreur */

$liste = isset($commandes) && is_array($commandes) ? $commandes : [];
$listeStatuts = isset($statuts) && is_array($statuts) ? $statuts : [];
$filtresActifs = isset($filtres) && is_array($filtres)
    ? $filtres
    : ['q' => '', 'statut_id' => '', 'date_debut' => '', 'date_fin' => '', 'supprimees' => '', 'tri' => 'date_desc'];
$pag = isset($pagination) && is_array($pagination)
    ? $pagination
    : ['page' => 1, 'total' => count($liste), 'total_pages' => 1];
$peutGerer = isset($peut_gerer) && $peut_gerer === true;

$formaterStatut = static function (string $statut): array {
    return match ($statut) {
        'payee' => ['Payée', 'badge-info'],
        'livree' => ['Livrée', 'badge-success'],
        'annulee' => ['Annulée', 'badge-danger'],
        default => ['En attente', 'badge-warning'],
    };
};

$formaterNumero = static function (array $cmd): string {
    $ts = strtotime((string) $cmd['date_commande']);
    $annee = $ts !== false ? date('Y', $ts) : date('Y');
    return sprintf('CMD-%s-%03d', $annee, (int) $cmd['id']);
};

$formaterDate = static function (?string $valeur): string {
    if ($valeur === null || trim($valeur) === '') {
        return '—';
    }
    $ts = strtotime($valeur);
    return $ts !== false ? date('d/m/Y H:i', $ts) : $valeur;
};

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Commandes</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-delete-commande').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var num = form.getAttribute('data-numero') || 'cette commande';
                if (!window.confirm('Supprimer la commande ' + num + ' ?')) {
                    event.preventDefault();
                }
            });
        });
        document.querySelectorAll('.js-cancel-commande').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var num = form.getAttribute('data-numero') || 'cette commande';
                if (!window.confirm('Annuler la commande ' + num + ' et restaurer le stock des produits ?')) {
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
        <p class="eyebrow">Ventes</p>
        <h1>Commandes</h1>
        <p class="page-sub"><?= app_e((string) $pag['total']) ?> commande(s) trouvée(s).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>commandes/nouvelle">
            <?= app_icon('plus', 16) ?>
            <span>Nouvelle commande</span>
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
    <form class="toolbar" method="get" action="<?= app_e($base_url) ?>commandes">
        <div class="search">
            <label class="sr-only" for="q">Rechercher une commande</label>
            <input id="q" name="q" type="search" value="<?= app_e($filtresActifs['q']) ?>" placeholder="N° ou nom du client…">
        </div>
        <select class="select" name="statut_id" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            <?php foreach ($listeStatuts as $st) : ?>
                <?php [$libelleSt] = $formaterStatut($st['libelle']); ?>
                <option value="<?= app_e((string) $st['id']) ?>" <?= $filtresActifs['statut_id'] === (string) $st['id'] ? 'selected' : '' ?>>
                    <?= app_e($libelleSt) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input class="input" type="date" name="date_debut" value="<?= app_e($filtresActifs['date_debut']) ?>" aria-label="Date de début">
        <input class="input" type="date" name="date_fin" value="<?= app_e($filtresActifs['date_fin']) ?>" aria-label="Date de fin">
        <select class="select" name="tri" aria-label="Trier par">
            <option value="date_desc" <?= $filtresActifs['tri'] === 'date_desc' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="date_asc" <?= $filtresActifs['tri'] === 'date_asc' ? 'selected' : '' ?>>Plus anciennes</option>
            <option value="total_desc" <?= $filtresActifs['tri'] === 'total_desc' ? 'selected' : '' ?>>Total décroissant</option>
            <option value="total_asc" <?= $filtresActifs['tri'] === 'total_asc' ? 'selected' : '' ?>>Total croissant</option>
        </select>
        <label class="check-row">
            <input type="checkbox" name="en_retard" value="1" <?= !empty($filtresActifs['en_retard']) ? 'checked' : '' ?>>
            <span>En retard (&gt; 3 j)</span>
        </label>
        <?php if ($peutGerer) : ?>
            <label class="check-row">
                <input type="checkbox" name="supprimees" value="1" <?= !empty($filtresActifs['supprimees']) ? 'checked' : '' ?>>
                <span>Inclure supprimées</span>
            </label>
        <?php endif; ?>
        <button type="submit" class="btn btn-secondary">Filtrer</button>
    </form>

    <?php if ($liste === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('orders', 24) ?></span>
                <h3>Aucune commande</h3>
                <p>Aucune commande ne correspond aux critères actuels.</p>
                <a class="btn btn-primary" href="<?= app_e($base_url) ?>commandes/nouvelle">Créer une commande</a>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th class="num">Articles</th>
                        <th class="num">Total</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($liste as $cmd) : ?>
                        <?php
                        [$libelleStatut, $classeBadge] = $formaterStatut($cmd['statut']);
                        $nomClient = trim($cmd['client_nom'] . ($cmd['client_prenom'] !== null && $cmd['client_prenom'] !== '' ? ' ' . $cmd['client_prenom'] : ''));
                        $numero = $formaterNumero($cmd);
                        $estSupprimee = $cmd['supprime_le'] !== null;
                        $peutAnnuler = !$estSupprimee && in_array($cmd['statut'], ['en_attente', 'payee'], true);
                        $peutSupprimer = $peutGerer && !$estSupprimee && in_array($cmd['statut'], ['annulee', 'livree'], true);
                        ?>
                        <tr>
                            <td class="mono">
                                <a href="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>">
                                    <?= app_e($numero) ?>
                                </a>
                            </td>
                            <td><?= app_e($formaterDate($cmd['date_commande'])) ?></td>
                            <td>
                                <a href="<?= app_e($base_url) ?>clients/<?= app_e((string) $cmd['client_id']) ?>">
                                    <?= app_e($nomClient) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge <?= app_e($classeBadge) ?>"><?= app_e($libelleStatut) ?></span>
                                <?php if ($estSupprimee) : ?>
                                    <span class="badge badge-plain">Supprimée</span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= app_e((string) $cmd['nb_articles']) ?></td>
                            <td class="num"><?= app_e(number_format($cmd['total'], 0, ',', ' ')) ?> Ar</td>
                            <td class="actions">
                                <a class="btn btn-secondary btn-sm" href="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>">
                                    Voir
                                </a>
                                <?php if ($peutAnnuler) : ?>
                                    <form class="js-cancel-commande" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>/statut" data-numero="<?= app_e($numero) ?>" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <input type="hidden" name="statut" value="annulee">
                                        <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($peutSupprimer) : ?>
                                    <form class="js-delete-commande" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>/supprimer" data-numero="<?= app_e($numero) ?>" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($estSupprimee && $peutGerer) : ?>
                                    <form method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>/restaurer" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Restaurer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pag['total_pages'] > 1) : ?>
            <div class="pagination" aria-label="Pagination">
                <?php for ($p = 1; $p <= $pag['total_pages']; $p++) : ?>
                    <?php
                    $qs = http_build_query(array_filter([
                        'q' => $filtresActifs['q'],
                        'statut_id' => $filtresActifs['statut_id'],
                        'date_debut' => $filtresActifs['date_debut'],
                        'date_fin' => $filtresActifs['date_fin'],
                        'supprimees' => $filtresActifs['supprimees'],
                        'en_retard' => $filtresActifs['en_retard'] ?? '',
                        'tri' => $filtresActifs['tri'],
                        'page' => $p,
                    ], static fn ($v): bool => $v !== '' && $v !== null));
                    ?>
                    <a href="<?= app_e($base_url) ?>commandes?<?= app_e($qs) ?>"
                       class="<?= $p === $pag['page'] ? 'is-active' : '' ?>"
                       <?= $p === $pag['page'] ? 'aria-current="page"' : '' ?>>
                        <?= app_e((string) $p) ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Commandes · Papeterie',
    'page' => 'commandes',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
