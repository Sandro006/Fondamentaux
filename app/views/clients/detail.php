<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,adresse:?string,cree_par:?int,cree_le:string,supprime_le:?string,createur_nom:?string,createur_role:?string} $client */
/** @var list<array{id:int,statut:string,date_commande:string,total:float}> $commandes */
/** @var array{nb_commandes:int,total_cumule:float,derniere_commande:?string,en_attente:int} $resume */
/** @var string|null $message */
/** @var string|null $erreur */

$listeCommandes = isset($commandes) && is_array($commandes) ? $commandes : [];
$stats = isset($resume) && is_array($resume)
    ? $resume
    : ['nb_commandes' => 0, 'total_cumule' => 0.0, 'derniere_commande' => null, 'en_attente' => 0];

$nomComplet = trim($client['nom'] . ($client['prenom'] !== null && $client['prenom'] !== '' ? ' ' . $client['prenom'] : ''));

$formaterDate = static function (?string $valeur, bool $avecHeure = false): string {
    if ($valeur === null || trim($valeur) === '') {
        return '—';
    }
    $ts = strtotime($valeur);
    if ($ts === false) {
        return $valeur;
    }
    return $avecHeure ? date('d/m/Y à H:i', $ts) : date('d/m/Y', $ts);
};

$formaterStatut = static function (string $statut): array {
    return match ($statut) {
        'payee' => ['Payée', 'badge-info'],
        'livree' => ['Livrée', 'badge-success'],
        'annulee' => ['Annulée', 'badge-danger'],
        default => ['En attente', 'badge-warning'],
    };
};

$formaterNumeroCommande = static function (array $cmd): string {
    $ts = strtotime($cmd['date_commande']);
    $annee = $ts !== false ? date('Y', $ts) : date('Y');
    return sprintf('CMD-%s-%03d', $annee, $cmd['id']);
};

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>clients">Clients</a>
<span class="sep">/</span>
<span class="current"><?= app_e($nomComplet) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-delete-client').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var nom = form.getAttribute('data-nom') || 'ce client';
                if (!window.confirm('Supprimer le client « ' + nom + ' » ? Ses commandes seront conservées.')) {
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
        <p class="eyebrow">Fiche client</p>
        <div class="detail-title">
            <h1><?= app_e($nomComplet) ?></h1>
            <span class="badge badge-success">Client actif</span>
        </div>
        <p class="page-sub">Client depuis le <?= app_e($formaterDate($client['cree_le'])) ?>.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>clients">
            <?= app_icon('arrow-left', 16) ?>
            <span>Retour</span>
        </a>
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>clients/<?= app_e((string) $client['id']) ?>/modifier">
            <?= app_icon('edit', 16) ?>
            <span>Modifier</span>
        </a>
        <form class="inline-form js-delete-client"
              method="post"
              action="<?= app_e($base_url) ?>clients/<?= app_e((string) $client['id']) ?>/supprimer"
              data-nom="<?= app_e($nomComplet) ?>">
            <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
            <button type="submit" class="btn btn-danger-ghost">
                <?= app_icon('trash', 16) ?>
                <span>Supprimer</span>
            </button>
        </form>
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

<div class="detail-grid">
    <section class="card">
        <div class="card-head">
            <h2>Coordonnées</h2>
            <span class="muted">Fiche #<?= app_e((string) $client['id']) ?></span>
        </div>
        <div class="card-body">
            <dl class="info-list">
                <dt>Nom</dt>
                <dd><?= app_e($client['nom']) ?></dd>
                <dt>Prénom</dt>
                <dd><?= app_e($client['prenom'] !== null && $client['prenom'] !== '' ? $client['prenom'] : '—') ?></dd>
                <dt>E-mail</dt>
                <dd><?= app_e($client['email'] !== null && $client['email'] !== '' ? $client['email'] : '—') ?></dd>
                <dt>Téléphone</dt>
                <dd><?= app_e($client['telephone'] !== null && $client['telephone'] !== '' ? $client['telephone'] : '—') ?></dd>
                <dt>Adresse</dt>
                <dd><?= app_e($client['adresse'] !== null && $client['adresse'] !== '' ? $client['adresse'] : '—') ?></dd>
                <dt>Créé le</dt>
                <dd><?= app_e($formaterDate($client['cree_le'], true)) ?></dd>
                <dt>Créé par</dt>
                <dd>
                    <?php if (!empty($client['createur_nom'])) : ?>
                        <?= app_e($client['createur_nom']) ?>
                        <?php if (!empty($client['createur_role'])) : ?>
                            <span class="muted small">(<?= app_e($client['createur_role']) ?>)</span>
                        <?php endif; ?>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </dd>
            </dl>
        </div>
    </section>

    <div class="stack">
        <section class="card">
            <div class="card-head">
                <h2>Résumé</h2>
            </div>
            <div class="card-body">
                <dl class="summary-list">
                    <div><dt>Commandes</dt><dd><?= app_e((string) $stats['nb_commandes']) ?></dd></div>
                    <div><dt>Total cumulé</dt><dd><?= app_e(number_format((float) $stats['total_cumule'], 0, ',', ' ')) ?> Ar</dd></div>
                    <div><dt>Dernière commande</dt><dd><?= app_e($formaterDate($stats['derniere_commande'])) ?></dd></div>
                    <div><dt>En attente</dt><dd><?= app_e((string) $stats['en_attente']) ?></dd></div>
                    <div><dt>Statut</dt><dd>Actif</dd></div>
                </dl>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Historique</h2>
            </div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach (array_slice($listeCommandes, 0, 5) as $cmd) : ?>
                        <?php [$libelleStatut] = $formaterStatut($cmd['statut']); ?>
                        <li>
                            <time datetime="<?= app_e($cmd['date_commande']) ?>">
                                <?= app_e($formaterDate($cmd['date_commande'], true)) ?>
                            </time>
                            Commande <strong><?= app_e($formaterNumeroCommande($cmd)) ?></strong>
                            (<?= app_e(mb_strtolower($libelleStatut, 'UTF-8')) ?>).
                        </li>
                    <?php endforeach; ?>
                    <li>
                        <time datetime="<?= app_e($client['cree_le']) ?>">
                            <?= app_e($formaterDate($client['cree_le'], true)) ?>
                        </time>
                        Fiche client créée<?= !empty($client['createur_nom']) ? ' par ' . app_e($client['createur_nom']) : '' ?>.
                    </li>
                </ul>
            </div>
        </section>
    </div>
</div>

<section class="card" style="margin-top: 18px;">
    <div class="card-head">
        <h2>Commandes du client</h2>
        <span class="muted"><?= count($listeCommandes) ?> commande(s)</span>
    </div>
    <?php if ($listeCommandes === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('orders', 24) ?></span>
                <h3>Aucune commande</h3>
                <p>Ce client n'a pas encore passé de commande.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listeCommandes as $cmd) : ?>
                        <?php [$libelleStatut, $classeBadge] = $formaterStatut($cmd['statut']); ?>
                        <tr>
                            <td class="mono"><?= app_e($formaterNumeroCommande($cmd)) ?></td>
                            <td><?= app_e($formaterDate($cmd['date_commande'])) ?></td>
                            <td><span class="badge <?= app_e($classeBadge) ?>"><?= app_e($libelleStatut) ?></span></td>
                            <td class="num"><?= app_e(number_format($cmd['total'], 0, ',', ' ')) ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-total">
                        <td colspan="3">Total des commandes</td>
                        <td class="num"><?= app_e(number_format((float) $stats['total_cumule'], 0, ',', ' ')) ?> Ar</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => $nomComplet . ' · Clients · Papeterie',
    'page' => 'clients',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
