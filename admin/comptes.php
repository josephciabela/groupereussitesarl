<?php
require_once __DIR__ . '/lib.php';

$users = gr_users();
$me = gr_current_user();

function find_user(array $users, string $name): int
{
    foreach ($users as $i => $u) if (strcasecmp($u['username'] ?? '', $name) === 0) return $i;
    return -1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gr_csrf_ok()) { gr_flash('Session expirée : rechargez la page.', 'error'); gr_redirect('comptes.php'); }
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['username'] ?? '');
    $pw = (string) ($_POST['password'] ?? '');
    $pw2 = (string) ($_POST['password2'] ?? '');

    if ($action === 'create') {
        if (!preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $name)) gr_flash("Nom d'utilisateur : 3 à 40 caractères (lettres, chiffres, point, tiret).", 'error');
        elseif (find_user($users, $name) >= 0) gr_flash('Ce nom d\'utilisateur existe déjà.', 'error');
        elseif (strlen($pw) < 8) gr_flash('Le mot de passe doit contenir au moins 8 caractères.', 'error');
        elseif ($pw !== $pw2) gr_flash('Les deux mots de passe ne sont pas identiques.', 'error');
        else {
            $users[] = ['username' => $name, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => date('Y-m-d H:i'), 'created_by' => $me];
            gr_users_save($users) ? gr_flash("Compte « $name » créé.") : gr_flash("Impossible d'écrire dans data/admin_users.json.", 'error');
        }
    }

    if ($action === 'password') {
        $i = find_user($users, $name);
        $self = strcasecmp($name, $me) === 0;
        if ($i < 0) gr_flash('Compte introuvable.', 'error');
        elseif ($self && !gr_password_ok($users[$i], (string) ($_POST['current'] ?? ''))) gr_flash('Mot de passe actuel incorrect.', 'error');
        elseif (strlen($pw) < 8) gr_flash('Le nouveau mot de passe doit contenir au moins 8 caractères.', 'error');
        elseif ($pw !== $pw2) gr_flash('Les deux mots de passe ne sont pas identiques.', 'error');
        else {
            $users[$i]['password'] = password_hash($pw, PASSWORD_DEFAULT);
            gr_users_save($users) ? gr_flash('Mot de passe modifié pour « ' . $users[$i]['username'] . ' ».') : gr_flash("Impossible d'écrire dans data/admin_users.json.", 'error');
        }
    }

    if ($action === 'delete') {
        $i = find_user($users, $name);
        if ($i < 0) gr_flash('Compte introuvable.', 'error');
        elseif (strcasecmp($name, $me) === 0) gr_flash('Vous ne pouvez pas supprimer votre propre compte.', 'error');
        elseif (count($users) <= 1) gr_flash('Impossible de supprimer le dernier compte.', 'error');
        else {
            array_splice($users, $i, 1);
            gr_users_save($users) ? gr_flash("Compte « $name » supprimé.") : gr_flash("Impossible d'écrire dans data/admin_users.json.", 'error');
        }
    }
    gr_redirect('comptes.php');
}

gr_admin_head('Comptes', 'comptes');
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="p-3 pb-0"><h2 class="card-h">Comptes administrateurs (<?= count($users) ?>)</h2></div>
      <div class="rows">
        <?php foreach ($users as $u): $isMe = strcasecmp($u['username'], $me) === 0; ?>
          <div class="row-item" style="grid-template-columns:42px minmax(0,1fr) auto">
            <i class="bi bi-person-circle" style="font-size:32px;color:var(--b2)"></i>
            <div>
              <strong><?= h($u['username']) ?></strong> <?php if ($isMe): ?><span class="chip">vous</span><?php endif; ?>
              <div class="help">
                <?= !empty($u['last_login']) ? 'Dernière connexion : ' . h($u['last_login']) : 'Jamais connecté depuis la mise à jour' ?>
                <?= strpos((string) ($u['password'] ?? ''), '$2y$') === 0 ? '' : ' · <span class="text-danger">mot de passe à sécuriser (se connecter une fois)</span>' ?>
              </div>
            </div>
            <div class="acts">
              <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#pw-<?= h(md5($u['username'])) ?>"><i class="bi bi-key"></i> Mot de passe</button>
              <?php if (!$isMe): ?>
                <form method="post" data-confirm="Supprimer le compte « <?= h($u['username']) ?> » ?">
                  <?= gr_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="username" value="<?= h($u['username']) ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
          <div class="collapse px-3 pb-3" id="pw-<?= h(md5($u['username'])) ?>">
            <form method="post" class="row g-2 align-items-end">
              <?= gr_csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="username" value="<?= h($u['username']) ?>">
              <?php if ($isMe): ?>
                <div class="col-md-4"><label class="form-label">Mot de passe actuel</label><input type="password" name="current" class="form-control" required autocomplete="current-password"></div>
              <?php endif; ?>
              <div class="col-md-4"><label class="form-label">Nouveau</label><input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password"></div>
              <div class="col-md-4"><label class="form-label">Confirmer</label><input type="password" name="password2" class="form-control" minlength="8" required autocomplete="new-password"></div>
              <div class="col-12"><button class="btn btn-brand btn-sm">Enregistrer le mot de passe</button></div>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card p-3">
      <h2 class="card-h">Créer un compte</h2>
      <form method="post" class="vstack gap-3">
        <?= gr_csrf_field() ?><input type="hidden" name="action" value="create">
        <div>
          <label class="form-label" for="nu">Nom d'utilisateur</label>
          <input id="nu" name="username" class="form-control" placeholder="ex. : prenom.nom" pattern="[a-zA-Z0-9._\-]{3,40}" required>
        </div>
        <div>
          <label class="form-label" for="np">Mot de passe</label>
          <input id="np" type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
          <div class="help mt-1">8 caractères minimum.</div>
        </div>
        <div>
          <label class="form-label" for="np2">Confirmer le mot de passe</label>
          <input id="np2" type="password" name="password2" class="form-control" minlength="8" required autocomplete="new-password">
        </div>
        <button class="btn btn-brand">Créer le compte</button>
      </form>
      <p class="help mt-3 mb-0">Tous les comptes ont les mêmes droits. Les mots de passe sont enregistrés chiffrés : personne ne peut les relire, on peut seulement les remplacer.</p>
    </div>
  </div>
</div>
<?php gr_admin_foot();
