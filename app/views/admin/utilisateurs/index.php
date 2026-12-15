<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var list<array{
 *     id: int,
 *     nom: string,
 *     email: string,
 *     role_id: int,
 *     role: string,
 *     email_verifie_le: string|null,
 *     en_attente: array{email: string, expire_le: string}|null
 * }> $utilisateurs
 * @var list<string> $roles
 * @var string|null $message
 * @var string|null $erreur
 */

$utilisateursListe = isset($utilisateurs) && is_array($utilisateurs) ? $utilisateurs : [];
$rolesListe = isset($roles) && is_array($roles) ? $roles : [];

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>admin/utilisateurs">Administration</a>
<span class="sep">/</span>
<span class="current">Utilisateurs</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Utilisateurs</h1>
        <p class="page-sub">Gérez les rôles et les vérifications d'adresse e-mail des comptes.</p>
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
        Un changement de rôle prend effet à la prochaine connexion de l'utilisateur.
        Les liens de vérification sont stockés hachés : les renvoyer crée toujours un nouveau jeton.
    </div>
</div>

<section class="card">
    <?php if ($utilisateursListe === []) : ?>
        <div class="card-body">
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('clients', 24) ?></span>
                <h3>Aucun utilisateur</h3>
                <p>Aucun compte n'est enregistré.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>E-mail vérifié</th>
                        <th>Vérification en attente</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateursListe as $u) : ?>
                        <?php
                        $verifie = $u['email_verifie_le'] !== null;
                        $enAttente = $u['en_attente'];
                        $actionRole = $base_url . 'admin/utilisateurs/' . $u['id'] . '/role';
                        $actionRenvoyer = $base_url . 'admin/utilisateurs/' . $u['id'] . '/renvoyer-verification';
                        $actionAnnuler = $base_url . 'admin/utilisateurs/' . $u['id'] . '/annuler-verification';
                        ?>
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <strong><?= app_e($u['nom']) ?></strong>
                                    <span class="hint"><?= app_e($u['email']) ?></span>
                                </div>
                            </td>

                            <td>
                                <form method="post" action="<?= app_e($actionRole) ?>"
                                      style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                    <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                    <select name="role" class="select" aria-label="Rôle de <?= app_e($u['nom']) ?>">
                                        <?php foreach ($rolesListe as $roleOption) : ?>
                                            <option value="<?= app_e($roleOption) ?>" <?= $roleOption === $u['role'] ? 'selected' : '' ?>>
                                                <?= app_e($roleOption) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-secondary btn-sm" type="submit">
                                        <?= app_icon('check', 14) ?>
                                        <span>Appliquer</span>
                                    </button>
                                </form>
                            </td>

                            <td>
                                <?php if ($verifie) : ?>
                                    <span class="badge badge-success">Vérifiée</span>
                                    <span class="hint"><?= app_e(substr((string) $u['email_verifie_le'], 0, 10)) ?></span>
                                <?php else : ?>
                                    <span class="badge badge-warning">Non vérifiée</span>
                                    <form method="post" action="<?= app_e($actionRenvoyer) ?>" style="margin-top: 8px;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button class="btn btn-secondary btn-sm" type="submit">
                                            <?= app_icon('mail', 14) ?>
                                            <span>Renvoyer le lien</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($enAttente !== null) : ?>
                                    <div class="cell-main">
                                        <code><?= app_e($enAttente['email']) ?></code>
                                        <span class="hint">
                                            Lien valable jusqu'au <?= app_e(substr($enAttente['expire_le'], 0, 16)) ?> (UTC)
                                        </span>
                                    </div>
                                    <form method="post" action="<?= app_e($actionAnnuler) ?>" style="margin-top: 8px;">
                                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">
                                        <button class="btn btn-secondary btn-sm" type="submit">
                                            <?= app_icon('trash', 14) ?>
                                            <span>Annuler</span>
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <span class="hint">Aucune</span>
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
    'title' => 'Administration · Utilisateurs',
    'page' => 'admin_utilisateurs',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
