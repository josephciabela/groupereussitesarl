<?php
define('GR_ADMIN_PUBLIC', 1);
require_once __DIR__ . '/lib.php';

if (!empty($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) gr_redirect('dashboard.php');

// Freine les essais répétés : 5 erreurs => 1 minute d'attente
$_SESSION['gr_fails'] = $_SESSION['gr_fails'] ?? 0;
$_SESSION['gr_wait'] = $_SESSION['gr_wait'] ?? 0;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (time() < $_SESSION['gr_wait']) {
        $error = 'Trop de tentatives. Réessayez dans une minute.';
    } else {
        $u = trim($_POST['username'] ?? '');
        $p = (string) ($_POST['password'] ?? '');
        $users = gr_users();
        $ok = false;
        foreach ($users as $i => $usr) {
            if (strcasecmp((string) ($usr['username'] ?? ''), $u) === 0 && gr_password_ok($usr, $p)) {
                $ok = true;
                // Ancien mot de passe stocké en clair : on le chiffre au passage
                if (password_needs_rehash((string) $usr['password'], PASSWORD_DEFAULT)) {
                    $users[$i]['password'] = password_hash($p, PASSWORD_DEFAULT);
                    gr_users_save($users);
                }
                $users[$i]['last_login'] = date('Y-m-d H:i');
                gr_users_save($users);
                session_regenerate_id(true);
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_user'] = $usr['username'];
                $_SESSION['gr_fails'] = 0;
                gr_redirect('dashboard.php');
            }
        }
        if (!$ok) {
            $_SESSION['gr_fails']++;
            if ($_SESSION['gr_fails'] >= 5) { $_SESSION['gr_wait'] = time() + 60; $_SESSION['gr_fails'] = 0; }
            $error = "Nom d'utilisateur ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion | Admin Groupe Reussite</title>
  <link href="../assets/img/favicon.jpg" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="admin.css" rel="stylesheet">
</head>
<body>
  <div class="login-wrap">
    <div class="login-card">
      <div class="d-flex align-items-center gap-3 mb-4">
        <img src="../assets/img/favicon.jpg" alt="" style="width:52px;height:52px;border-radius:10px;object-fit:cover">
        <div>
          <h1>Espace admin</h1>
          <div class="help">Groupe Reussite SARL</div>
        </div>
      </div>

      <?php if ($error): ?><div class="alert alert-danger py-2"><?= h($error) ?></div><?php endif; ?>

      <form method="post" autocomplete="on">
        <div class="mb-3">
          <label class="form-label" for="u">Nom d'utilisateur</label>
          <input id="u" name="username" class="form-control form-control-lg" autocomplete="username" required autofocus value="<?= h($_POST['username'] ?? '') ?>">
        </div>
        <div class="mb-4">
          <label class="form-label" for="p">Mot de passe</label>
          <input id="p" name="password" type="password" class="form-control form-control-lg" autocomplete="current-password" required>
        </div>
        <button class="btn btn-brand btn-lg w-100">Se connecter</button>
      </form>
      <div class="text-center mt-3"><a href="../" class="help">Retour au site</a></div>
    </div>
  </div>
</body>
</html>
