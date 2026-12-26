<?php
/**
 * Espace admin — fonctions communes (refonte 12/2026)
 * Inclure en haut de chaque page d'admin :  require_once __DIR__ . '/lib.php';
 * (la connexion est vérifiée automatiquement, sauf si GR_ADMIN_PUBLIC est défini)
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

define('GR_ROOT', dirname(__DIR__));
define('GR_USERS_FILE', GR_ROOT . '/data/admin_users.json');
define('GR_REAL_FILE', GR_ROOT . '/data/realisations.json');

if (!defined('GR_ADMIN_PUBLIC')) {
    if (empty($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
        header('Location: login.php');
        exit;
    }
}

/* ---------- Sécurité ---------- */
if (empty($_SESSION['gr_csrf'])) $_SESSION['gr_csrf'] = bin2hex(random_bytes(16));

function gr_csrf(): string { return $_SESSION['gr_csrf']; }
function gr_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . gr_csrf() . '">'; }
function gr_csrf_ok(): bool { return hash_equals($_SESSION['gr_csrf'] ?? '', $_POST['csrf'] ?? ''); }
function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function gr_flash(string $msg, string $type = 'success'): void { $_SESSION['gr_flash'] = [$msg, $type]; }
function gr_redirect(string $url): void { header('Location: ' . $url); exit; }

/* ---------- Fichiers JSON ---------- */
function gr_json_read(string $file, $default = [])
{
    if (!is_file($file)) return $default;
    $d = json_decode((string) file_get_contents($file), true);
    return is_array($d) ? $d : $default;
}

function gr_json_write(string $file, $data): bool
{
    $dir = dirname($file);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}

/* ---------- Envoi de photos ---------- */
/**
 * Enregistre une photo envoyée (champ simple) dans $destDir.
 * Retourne le nom du fichier créé, ou null (format refusé, trop lourd, erreur).
 * Seules les vraies images JPG / PNG / WEBP sont acceptées.
 */
function gr_save_upload(string $tmp, string $origName, int $err, int $size, string $destDir, int $maxMo = 10): ?string
{
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) return null;
    if ($size > $maxMo * 1024 * 1024) return null;
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext === 'jpeg') $ext = 'jpg';
    if (!in_array($ext, ['jpg', 'png', 'webp'], true)) return null;
    $info = @getimagesize($tmp);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;

    if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
    $base = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', pathinfo($origName, PATHINFO_FILENAME)) ?: 'photo';
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($base)), '-') ?: 'photo';
    $name = uniqid() . '-' . substr($base, 0, 60) . '.' . $ext;
    return move_uploaded_file($tmp, rtrim($destDir, '/') . '/' . $name) ? $name : null;
}

/** Même chose pour un champ <input type="file" name="x[]" multiple>. Retourne [noms créés, nb refusés]. */
function gr_save_uploads(array $files, string $destDir): array
{
    $ok = [];
    $refus = 0;
    if (empty($files['name']) || !is_array($files['name'])) return [$ok, 0];
    foreach ($files['name'] as $i => $n) {
        if ($n === '' || $files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $saved = gr_save_upload($files['tmp_name'][$i], $n, (int) $files['error'][$i], (int) $files['size'][$i], $destDir);
        if ($saved) $ok[] = $saved; else $refus++;
    }
    return [$ok, $refus];
}

/* ---------- Comptes ---------- */
function gr_users(): array { return gr_json_read(GR_USERS_FILE, []); }

function gr_users_save(array $users): bool { return gr_json_write(GR_USERS_FILE, array_values($users)); }

/** Vérifie un mot de passe (haché, ou ancien format en clair). */
function gr_password_ok(array $user, string $password): bool
{
    $stored = (string) ($user['password'] ?? '');
    if ($stored === '') return false;
    if (strpos($stored, '$2y$') === 0 || strpos($stored, '$argon') === 0) return password_verify($password, $stored);
    return hash_equals($stored, $password);
}

function gr_current_user(): string { return (string) ($_SESSION['admin_user'] ?? ''); }

/* ---------- Galerie « Nos réalisations » ---------- */
require_once GR_ROOT . '/includes/realisations-lib.php';

/* ---------- Mise en page ---------- */
function gr_admin_head(string $title, string $active = ''): void
{
    $menu = [
        'dashboard' => ['dashboard.php', 'bi-speedometer2', 'Tableau de bord'],
        'projets' => ['add-project.php', 'bi-buildings', 'Projets'],
        'realisations' => ['realisations.php', 'bi-images', 'Nos réalisations'],
        'actualites' => ['actualites.php', 'bi-newspaper', 'Actualités'],
        'comptes' => ['comptes.php', 'bi-people', 'Comptes'],
    ];
    $flash = $_SESSION['gr_flash'] ?? null;
    unset($_SESSION['gr_flash']);
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($title) ?> | Admin Groupe Reussite</title>
  <link href="../assets/img/favicon.jpg" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="admin.css" rel="stylesheet">
</head>
<body>
<div class="adm">
  <aside class="adm-side" id="admSide">
    <a href="../" class="adm-brand" target="_blank" title="Voir le site">
      <img src="../assets/img/favicon.jpg" alt="">
      <span>Groupe Reussite<small>Espace admin</small></span>
    </a>
    <nav class="adm-nav">
      <?php foreach ($menu as $k => [$href, $icon, $label]): ?>
        <a href="<?= $href ?>" class="<?= $active === $k ? 'is-active' : '' ?>"><i class="bi <?= $icon ?>"></i> <?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="adm-side__foot">
      <div class="adm-me"><i class="bi bi-person-circle"></i> <?= h(gr_current_user() ?: 'Administrateur') ?></div>
      <a href="../" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
      <a href="deconnexion.php"><i class="bi bi-power"></i> Se déconnecter</a>
    </div>
  </aside>
  <div class="adm-main">
    <header class="adm-top">
      <button class="adm-burger" type="button" onclick="document.getElementById('admSide').classList.toggle('is-open')" aria-label="Menu"><i class="bi bi-list"></i></button>
      <h1><?= h($title) ?></h1>
    </header>
    <div class="adm-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash[1] === 'error' ? 'danger' : h($flash[1]) ?> adm-flash"><?= h($flash[0]) ?></div>
      <?php endif; ?>
    <?php
}

function gr_admin_foot(): void
{
    ?>
    </div>
  </div>
</div>
<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
  // Aperçu des photos choisies avant l'envoi
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var box = document.getElementById(inp.dataset.preview);
      if (!box) return;
      box.innerHTML = '';
      Array.prototype.forEach.call(inp.files, function (f) {
        if (!/^image\//.test(f.type)) return;
        var img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        box.appendChild(img);
      });
    });
  });
  // Confirmation des suppressions
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute('data-confirm');
    if (m && !confirm(m)) e.preventDefault();
  });
</script>
</body>
</html>
    <?php
}
