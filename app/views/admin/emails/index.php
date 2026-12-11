<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var list<array{
 *     date: string,
 *     destinataire: string,
 *     sujet: string,
 *     type: string,
 *     jeton: string|null,
 *     email_cible: string|null,
 *     expire_le: string|null,
 *     utilise_le: string|null
 * }> $mails
 * @var string|null $message
 * @var string|null $erreur
 */

$mailsListe = isset($mails) && is_array($mails) ? $mails : [];
$maintenant = gmdate('Y-m-d H:i:s');

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>admin/utilisateurs">Administration</a>
<span class="sep">/</span>
<span class="current">E-mails simulés</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>E-mails simulés</h1>
        <p class="page-sub">
            Contenu de <code>log/mails/</code> : les 50 derniers messages, du plus récent au plus ancien.
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>admin/utilisateurs">
            <?= app_icon('clients', 16) ?>
            <span>Utilisateurs</span>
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

<div class="alert alert-info" role="status" style="margin-bottom: 16px;">
    <span class="alert-icon" aria-hidden="true"><?= app_icon('info', 13) ?></span>
    <div>
        La validation d'un lien de vérification est identique à un clic dans l'e-mail :
        le jeton est consommé et l'adresse devient vérifiée.
        Les liens de réinitialisation de mot de passe ne sont jamais affichés ni validables ici.
    </div>
</div>

<section class="card">
    <?php if ($mailsListe === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('mail', 24) ?></span>
                <h3>Aucun e-mail simulé</h3>
                <p>Les messages envoyés par l'application apparaîtront ici.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Destinataire</th>
                        <th>Message</th>
                        <th>Lien</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mailsListe as $m) : ?>
                        <?php
                        $estVerification = $m['type'] === 'verification_email';
                        $estReinitialisation = $m['type'] === 'reinitialisation_mdp';
                        $jeton = $m['jeton'];
                        $dejaValide = $m['utilise_le'] !== null;
                        $expire = $m['expire_le'] !== null && $m['expire_le'] < $maintenant;
                        ?>
                        <tr>
                            <td>
                                <span class="hint"><?= app_e($m['date']) ?></span>
                            </td>
                            <td>
                                <div class="cell-main">
                                    <strong><?= app_e($m['destinataire']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <div class="cell-main">
                                    <span><?= app_e($m['sujet']) ?></span>
                                    <?php if ($estVerification) : ?>
                                        <span class="badge badge-info">Vérification</span>
                                    <?php elseif ($estReinitialisation) : ?>
                                        <span class="badge badge-warning">Réinitialisation</span>
                                    <?php else : ?>
                                        <span class="badge badge-plain">Autre</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($estVerification) : ?>
                                    <?php if ($m['email_cible'] !== null) : ?>
                                        <div class="cell-main">
                                            <code><?= app_e($m['email_cible']) ?></code>
                                            <span class="hint">
                                                Expire le <?= app_e(substr((string) $m['expire_le'], 0, 16)) ?> (UTC)
                                            </span>
                                            <?php if ($jeton !== null && !$dejaValide && !$expire) : ?>
                                                <a href="<?= app_e($base_url . 'verification-email/' . $jeton) ?>">
                                                    <?= app_icon('mail', 14) ?>
                                                    <span>Ouvrir le lien de vérification</span>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php else : ?>
                                        <span class="hint">Jeton absent de la base (ancien journal ?)</span>
                                    <?php endif; ?>
                                <?php elseif ($estReinitialisation) : ?>
                                    <span class="hint">Lien masqué : non validable depuis l'administration.</span>
                                <?php else : ?>
                                    <span class="hint">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($estVerification && $jeton !== null && !$dejaValide && !$expire) : ?>
                                    <form method="post" action="<?= app_e($base_url) ?>admin/emails/valider">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <input type="hidden" name="jeton" value="<?= app_e($jeton) ?>">
                                        <button class="btn btn-primary btn-sm" type="submit">
                                            <?= app_icon('check', 14) ?>
                                            <span>Valider l'adresse</span>
                                        </button>
                                    </form>
                                <?php elseif ($estVerification && $dejaValide) : ?>
                                    <span class="badge badge-success">Déjà validée</span>
                                <?php elseif ($estVerification && $expire) : ?>
                                    <span class="badge badge-warning">Expirée</span>
                                <?php else : ?>
                                    <span class="hint">—</span>
                                <?php endif; ?>
                            </td>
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
    'title' => 'Administration · E-mails simulés',
    'page' => 'admin_emails',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
