<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array{id:int,client_id:int,client_nom:string,client_prenom:?string,client_email:?string,client_telephone:?string,utilisateur_id:?int,utilisateur_nom:?string,statut_id:int,statut:string,date_commande:string,note:?string,supprime_le:?string,total:float} $commande */
/** @var list<array{id:int,commande_id:int,produit_id:int,reference:string,produit_nom:string,quantite:int,prix_unitaire:float,sous_total:float}> $lignes */
/** @var bool $peut_gerer */
/** @var string|null $message */
/** @var string|null $erreur */

$listeLignes = isset($lignes) && is_array($lignes) ? $lignes : [];
$peutGerer = isset($peut_gerer) && $peut_gerer === true;
$estSupprimee = $commande['supprime_le'] !== null;

$ts = strtotime($commande['date_commande']);
$numero = sprintf('CMD-%s-%03d', $ts !== false ? date('Y', $ts) : date('Y'), $commande['id']);
$nomClient = trim($commande['client_nom'] . ($commande['client_prenom'] !== null && $commande['client_prenom'] !== '' ? ' ' . $commande['client_prenom'] : ''));

$formaterStatut = static function (string $statut): array {
    return match ($statut) {
        'payee' => ['Payée', 'badge-info'],
        'livree' => ['Livrée', 'badge-success'],
        'annulee' => ['Annulée', 'badge-danger'],
        default => ['En attente', 'badge-warning'],
    };
};

[$libelleStatut, $classeBadge] = $formaterStatut($commande['statut']);

$formaterDate = static function (?string $valeur): string {
    if ($valeur === null || trim($valeur) === '') {
        return '—';
    }
    $t = strtotime($valeur);
    return $t !== false ? date('d/m/Y à H:i', $t) : $valeur;
};

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>commandes">Commandes</a>
<span class="sep">/</span>
<span class="current"><?= app_e($numero) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-confirm-action').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var msg = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
                if (!window.confirm(msg)) {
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
        <p class="eyebrow">Commande client</p>
        <h1>
            <?= app_e($numero) ?>
            <span class="badge <?= app_e($classeBadge) ?>" style="vertical-align:middle;margin-left:8px;"><?= app_e($libelleStatut) ?></span>
        </h1>
        <p class="page-sub">
            Créée le <?= app_e($formaterDate($commande['date_commande'])) ?>
            <?= $commande['utilisateur_nom'] !== null ? ' par ' . app_e($commande['utilisateur_nom']) : '' ?>.
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>commandes">
            <?= app_icon('arrow-left', 15) ?>
            <span>Retour</span>
        </a>
        <?php if ($estSupprimee && $peutGerer) : ?>
            <form class="js-confirm-action" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $commande['id']) ?>/restaurer" data-confirm="Restaurer cette commande ?">
                <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                <button type="submit" class="btn btn-primary">Restaurer la commande</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($estSupprimee) : ?>
    <div class="alert alert-error" role="status" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div>Commande supprimée le <?= app_e($formaterDate($commande['supprime_le'])) ?> — consultation en lecture seule.</div>
    </div>
<?php endif; ?>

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

<section class="card" style="margin-bottom: 18px;">
    <div class="card-head">
        <h2>Informations générales</h2>
    </div>
    <div class="card-body">
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:0;">
            <div>
                <dt class="muted small">Client</dt>
                <dd style="margin:4px 0 0;">
                    <a href="<?= app_e($base_url) ?>clients/<?= app_e((string) $commande['client_id']) ?>">
                        <strong><?= app_e($nomClient) ?></strong>
                    </a>
                </dd>
            </div>
            <div>
                <dt class="muted small">Contact</dt>
                <dd style="margin:4px 0 0;">
                    <?= app_e($commande['client_email'] ?? $commande['client_telephone'] ?? '—') ?>
                </dd>
            </div>
            <div>
                <dt class="muted small">Saisie par</dt>
                <dd style="margin:4px 0 0;"><?= app_e($commande['utilisateur_nom'] ?? '—') ?></dd>
            </div>
            <div>
                <dt class="muted small">Note</dt>
                <dd style="margin:4px 0 0;"><?= app_e($commande['note'] ?? '—') ?></dd>
            </div>
        </dl>
    </div>
</section>

<section class="card" style="margin-bottom: 18px;">
    <div class="card-head">
        <h2>Lignes de commande</h2>
        <span class="muted"><?= count($listeLignes) ?> ligne(s)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Produit</th>
                    <th class="num">Quantité</th>
                    <th class="num">Prix unitaire</th>
                    <th class="num">Sous-total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listeLignes as $ligne) : ?>
                    <tr>
                        <td class="mono"><?= app_e($ligne['reference']) ?></td>
                        <td><?= app_e($ligne['produit_nom']) ?></td>
                        <td class="num"><?= app_e((string) $ligne['quantite']) ?></td>
                        <td class="num"><?= app_e(number_format($ligne['prix_unitaire'], 0, ',', ' ')) ?> Ar</td>
                        <td class="num"><?= app_e(number_format($ligne['sous_total'], 0, ',', ' ')) ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-total">
                    <td colspan="4">Total de la commande</td>
                    <td class="num"><?= app_e(number_format($commande['total'], 0, ',', ' ')) ?> Ar</td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<?php if (!$estSupprimee) : ?>
    <section class="card">
        <div class="card-head">
            <h2>Actions sur la commande</h2>
        </div>
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:10px;">
            <?php if ($commande['statut'] === 'en_attente') : ?>
                <form class="js-confirm-action" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $commande['id']) ?>/statut" data-confirm="Marquer cette commande comme payée ?">
                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                    <input type="hidden" name="statut" value="payee">
                    <button type="submit" class="btn btn-primary">Marquer comme payée</button>
                </form>
            <?php endif; ?>

            <?php if ($commande['statut'] === 'payee') : ?>
                <form class="js-confirm-action" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $commande['id']) ?>/statut" data-confirm="Marquer cette commande comme livrée ?">
                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                    <input type="hidden" name="statut" value="livree">
                    <button type="submit" class="btn btn-primary">Marquer comme livrée</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($commande['statut'], ['en_attente', 'payee'], true)) : ?>
                <form class="js-confirm-action" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $commande['id']) ?>/statut" data-confirm="Annuler cette commande et restaurer le stock des produits ?">
                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                    <input type="hidden" name="statut" value="annulee">
                    <button type="submit" class="btn btn-danger">Annuler la commande</button>
                </form>
            <?php endif; ?>

            <?php if ($peutGerer && in_array($commande['statut'], ['annulee', 'livree'], true)) : ?>
                <form class="js-confirm-action" method="post" action="<?= app_e($base_url) ?>commandes/<?= app_e((string) $commande['id']) ?>/supprimer" data-confirm="Supprimer cette commande (suppression logique) ?">
                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                    <button type="submit" class="btn btn-danger">Supprimer la commande</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => $numero . ' · Commandes · Papeterie',
    'page' => 'commandes',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
