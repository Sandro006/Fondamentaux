<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,supprime_le:string}> $clients */
/** @var list<array{id:int,reference:string,nom:string,categorie_nom:string,prix_unitaire:float,stock:int,supprime_le:string}> $produits */
/** @var list<array{id:int,client_nom:string,client_prenom:?string,statut:string,date_commande:string,total:float,supprime_le:string}> $commandes */
/** @var bool $est_admin */
/** @var string|null $message */
/** @var string|null $erreur */

$listeClients = isset($clients) && is_array($clients) ? $clients : [];
$listeProduits = isset($produits) && is_array($produits) ? $produits : [];
$listeCommandes = isset($commandes) && is_array($commandes) ? $commandes : [];
$estAdmin = isset($est_admin) && $est_admin === true;
$totalSupprimes = count($listeClients) + count($listeProduits) + count($listeCommandes);

$formaterDate = static function (?string $valeur): string {
    if ($valeur === null || trim($valeur) === '') {
        return '—';
    }
    $ts = strtotime($valeur);
    return $ts !== false ? date('d/m/Y à H:i', $ts) : $valeur;
};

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

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Corbeille</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-restore-item').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var libelle = form.getAttribute('data-libelle') || 'cet élément';
                if (!window.confirm('Restaurer « ' + libelle + ' » ?')) {
                    event.preventDefault();
                }
            });
        });
        document.querySelectorAll('.js-hard-delete-item').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var libelle = form.getAttribute('data-libelle') || 'cet élément';
                if (!window.confirm('Action irréversible : supprimer définitivement « ' + libelle + ' » ?')) {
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
        <p class="eyebrow">Suivi</p>
        <h1>Corbeille</h1>
        <p class="page-sub">
            <?= app_e((string) $totalSupprimes) ?> élément(s) supprimé(s)
            (<?= app_e((string) count($listeCommandes)) ?> commande(s),
            <?= app_e((string) count($listeProduits)) ?> produit(s),
            <?= app_e((string) count($listeClients)) ?> client(s)).
        </p>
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

<?php if ($totalSupprimes === 0) : ?>
    <section class="card">
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('trash', 24) ?></span>
                <h3>La corbeille est vide</h3>
                <p>Aucun client, produit ou commande supprimé pour le moment.</p>
            </div>
        </div>
    </section>
<?php else : ?>
    <?php if ($listeCommandes !== []) : ?>
        <section class="card" style="margin-bottom: 18px;">
            <div class="card-head">
                <h2>Commandes supprimées</h2>
                <span class="muted"><?= count($listeCommandes) ?> élément(s)</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th class="num">Total</th>
                            <th>Supprimée le</th>
                            <th class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listeCommandes as $cmd) : ?>
                            <?php
                            [$libelleStatut, $classeBadge] = $formaterStatut($cmd['statut']);
                            $numero = $formaterNumero($cmd);
                            $nomClient = trim($cmd['client_nom'] . ($cmd['client_prenom'] !== null && $cmd['client_prenom'] !== '' ? ' ' . $cmd['client_prenom'] : ''));
                            ?>
                            <tr>
                                <td class="mono">
                                    <a href="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>">
                                        <?= app_e($numero) ?>
                                    </a>
                                </td>
                                <td><?= app_e($nomClient) ?></td>
                                <td><span class="badge <?= app_e($classeBadge) ?>"><?= app_e($libelleStatut) ?></span></td>
                                <td class="num"><?= app_e(number_format($cmd['total'], 0, ',', ' ')) ?> Ar</td>
                                <td><?= app_e($formaterDate($cmd['supprime_le'])) ?></td>
                                <td class="actions">
                                    <form class="js-restore-item"
                                          method="post"
                                          action="<?= app_e($base_url) ?>corbeille/commandes/<?= app_e((string) $cmd['id']) ?>/restaurer"
                                          data-libelle="<?= app_e($numero) ?>"
                                          style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Restaurer</button>
                                    </form>
                                    <?php if ($estAdmin) : ?>
                                        <form class="js-hard-delete-item"
                                              method="post"
                                              action="<?= app_e($base_url) ?>corbeille/commandes/<?= app_e((string) $cmd['id']) ?>/supprimer-definitivement"
                                              data-libelle="<?= app_e($numero) ?>"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($listeProduits !== []) : ?>
        <section class="card" style="margin-bottom: 18px;">
            <div class="card-head">
                <h2>Produits supprimés</h2>
                <span class="muted"><?= count($listeProduits) ?> élément(s)</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th class="num">Prix</th>
                            <th class="num">Stock</th>
                            <th>Supprimé le</th>
                            <th class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listeProduits as $prod) : ?>
                            <tr>
                                <td class="mono"><?= app_e($prod['reference']) ?></td>
                                <td><strong><?= app_e($prod['nom']) ?></strong></td>
                                <td><?= app_e($prod['categorie_nom']) ?></td>
                                <td class="num"><?= app_e(number_format($prod['prix_unitaire'], 0, ',', ' ')) ?> Ar</td>
                                <td class="num"><?= app_e((string) $prod['stock']) ?></td>
                                <td><?= app_e($formaterDate($prod['supprime_le'])) ?></td>
                                <td class="actions">
                                    <form class="js-restore-item"
                                          method="post"
                                          action="<?= app_e($base_url) ?>corbeille/produits/<?= app_e((string) $prod['id']) ?>/restaurer"
                                          data-libelle="<?= app_e($prod['nom']) ?>"
                                          style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Restaurer</button>
                                    </form>
                                    <?php if ($estAdmin) : ?>
                                        <form class="js-hard-delete-item"
                                              method="post"
                                              action="<?= app_e($base_url) ?>corbeille/produits/<?= app_e((string) $prod['id']) ?>/supprimer-definitivement"
                                              data-libelle="<?= app_e($prod['nom']) ?>"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($listeClients !== []) : ?>
        <section class="card">
            <div class="card-head">
                <h2>Clients supprimés</h2>
                <span class="muted"><?= count($listeClients) ?> élément(s)</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>E-mail</th>
                            <th>Téléphone</th>
                            <th>Supprimé le</th>
                            <th class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listeClients as $cl) : ?>
                            <?php $nomComplet = trim($cl['nom'] . ($cl['prenom'] !== null && $cl['prenom'] !== '' ? ' ' . $cl['prenom'] : '')); ?>
                            <tr>
                                <td><strong><?= app_e($nomComplet) ?></strong></td>
                                <td><?= app_e($cl['email'] ?? '—') ?></td>
                                <td><?= app_e($cl['telephone'] ?? '—') ?></td>
                                <td><?= app_e($formaterDate($cl['supprime_le'])) ?></td>
                                <td class="actions">
                                    <form class="js-restore-item"
                                          method="post"
                                          action="<?= app_e($base_url) ?>corbeille/clients/<?= app_e((string) $cl['id']) ?>/restaurer"
                                          data-libelle="<?= app_e($nomComplet) ?>"
                                          style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Restaurer</button>
                                    </form>
                                    <?php if ($estAdmin) : ?>
                                        <form class="js-hard-delete-item"
                                              method="post"
                                              action="<?= app_e($base_url) ?>corbeille/clients/<?= app_e((string) $cl['id']) ?>/supprimer-definitivement"
                                              data-libelle="<?= app_e($nomComplet) ?>"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Corbeille · Papeterie',
    'page' => 'corbeille',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
