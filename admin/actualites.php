<?php
/**
 * Admin — Publications (Actualités)  ·  refonte 12/2026
 * Les publications sont enregistrées dans data/actualites.json
 * Les photos envoyées vont dans assets/img/uploads/actualites/
 * Les vidéos YouTube s'ajoutent toutes seules (chaîne @groupereussitesarl).
 */
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../includes/actualites-lib.php';

$jsonFile = gr_actu_json_file();
$uploadRel = 'assets/img/uploads/actualites/';
$uploadDir = dirname(__DIR__) . '/' . $uploadRel;

if (empty($_SESSION['gr_csrf'])) $_SESSION['gr_csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['gr_csrf'];

function load_pubs(string $file): array
{
    if (!is_file($file)) return [];
    $d = json_decode((string) file_get_contents($file), true);
    if (!is_array($d)) return [];
    return isset($d['publications']) && is_array($d['publications']) ? $d['publications'] : [];
}

function save_pubs(string $file, array $pubs): bool
{
    usort($pubs, function ($a, $b) { return strcmp($b['date'] ?? '', $a['date'] ?? ''); });
    if (is_file($file)) @copy($file, preg_replace('/\.json$/', '.backup.json', $file));
    $json = json_encode(['publications' => array_values($pubs)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents($file, $json, LOCK_EX) !== false;
}

$pubs = load_pubs($jsonFile);
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $msg = 'Session expirée : rechargez la page puis recommencez.';
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {
            $slug = $_POST['slug'] ?? '';
            $pubs = array_values(array_filter($pubs, function ($p) use ($slug) { return ($p['slug'] ?? '') !== $slug; }));
            if (save_pubs($jsonFile, $pubs)) $msg = 'Publication supprimée.';
            else { $msg = "Impossible d'écrire dans data/actualites.json (droits du dossier data)."; $msgType = 'danger'; }
        }

        if ($action === 'refresh_youtube') {
            $cache = gr_actu_cache_file();
            if (is_file($cache)) @unlink($cache);
            $n = count(gr_actu_videos());
            $msg = "Vidéos YouTube actualisées ($n vidéo" . ($n > 1 ? 's' : '') . ').';
        }

        if ($action === 'save') {
            $orig = $_POST['orig_slug'] ?? '';
            $title = trim($_POST['title'] ?? '');
            if ($title === '') {
                $msg = 'Le titre est obligatoire.';
                $msgType = 'danger';
            } else {
                // Photos existantes conservées (dans l'ordre) + légendes
                $images = [];
                $captions = [];
                foreach ((array) ($_POST['img'] ?? []) as $k => $path) {
                    if (!empty($_POST['img_del'][$k])) continue;
                    $path = trim($path);
                    if ($path === '' || strpos($path, '..') !== false) continue;
                    $images[] = $path;
                    $captions[] = trim($_POST['img_cap'][$k] ?? '');
                }
                // Nouvelles photos
                if (!empty($_FILES['photos']['name'][0])) {
                    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
                    foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
                        if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
                        $ext = strtolower(pathinfo($_FILES['photos']['name'][$i], PATHINFO_EXTENSION));
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
                        if ($_FILES['photos']['size'][$i] > 10 * 1024 * 1024) continue;
                        if (@getimagesize($tmp) === false) continue;
                        $name = uniqid() . '-' . gr_actu_slug(pathinfo($_FILES['photos']['name'][$i], PATHINFO_FILENAME)) . '.' . $ext;
                        if (move_uploaded_file($tmp, $uploadDir . $name)) {
                            $images[] = $uploadRel . $name;
                            $captions[] = '';
                        }
                    }
                }

                $slug = $orig !== '' ? $orig : gr_actu_slug($title);
                if ($orig === '') { // slug unique
                    $base = $slug; $n = 2;
                    $slugs = array_column($pubs, 'slug');
                    while (in_array($slug, $slugs, true)) $slug = $base . '-' . $n++;
                }

                $paras = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($_POST['content'] ?? '')))));
                $pub = [
                    'slug' => $slug,
                    'category' => trim($_POST['category'] ?? '') ?: 'Actualité',
                    'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['date'] ?? '') ? $_POST['date'] : date('Y-m-d'),
                    'featured' => !empty($_POST['featured']),
                    'published' => !empty($_POST['published']),
                    'title' => $title,
                    'excerpt' => trim($_POST['excerpt'] ?? ''),
                    'content' => $paras,
                    'images' => $images,
                    'captions' => $captions,
                    'cta_label' => trim($_POST['cta_label'] ?? ''),
                    'cta_url' => trim($_POST['cta_url'] ?? ''),
                ];

                // Une seule publication "À la une"
                if ($pub['featured']) foreach ($pubs as &$p) $p['featured'] = false;
                unset($p);

                $found = false;
                foreach ($pubs as $i => $p) {
                    if (($p['slug'] ?? '') === $orig && $orig !== '') { $pubs[$i] = $pub; $found = true; break; }
                }
                if (!$found) $pubs[] = $pub;

                if (save_pubs($jsonFile, $pubs)) {
                    $msg = $found ? 'Publication mise à jour.' : 'Publication ajoutée.';
                    $pubs = load_pubs($jsonFile);
                } else {
                    $msg = "Impossible d'écrire dans data/actualites.json (droits du dossier data).";
                    $msgType = 'danger';
                }
            }
        }
    }
}

// Publication en cours d'édition
$edit = null;
if (isset($_GET['edit'])) {
    foreach ($pubs as $p) if (($p['slug'] ?? '') === $_GET['edit']) $edit = $p;
}
$isNew = isset($_GET['new']);
$form = $edit ?: ($isNew ? ['date' => date('Y-m-d'), 'published' => true] : null);
$cats = array_values(array_unique(array_merge(['Réalisation', 'Chantier', 'Conception', 'Matériaux', 'Services', 'Télécom', 'Événement'], array_column($pubs, 'category'))));

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function img_src($p) { return preg_match('#^https?://#', $p) ? $p : '../' . ltrim($p, '/'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Actualités | Admin Groupe Reussite</title>
  <link href="../assets/img/favicon.jpg" rel="icon">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #f4f4f2; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #24170f; }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 16px 60px; }
    h1 { font-weight: 800; color: #370909; font-size: 30px; }
    .card { border: 1px solid #e4ded6; border-radius: 14px; }
    .pub { display: grid; grid-template-columns: 96px 1fr auto; gap: 16px; align-items: center; padding: 12px; border-bottom: 1px solid #eee; }
    .pub:last-child { border-bottom: 0; }
    .pub img, .pub .noimg { width: 96px; height: 66px; object-fit: cover; border-radius: 8px; background: #370909; }
    .badge-cat { background: #f2c94c; color: #370909; }
    .btn-brand { background: #370909; color: #fff; border: 0; }
    .btn-brand:hover { background: #5c2c04; color: #fff; }
    .imgrow { display: grid; grid-template-columns: 90px 1fr auto; gap: 12px; align-items: center; padding: 8px; border: 1px solid #eee; border-radius: 10px; margin-bottom: 8px; background: #fff; }
    .imgrow img { width: 90px; height: 60px; object-fit: cover; border-radius: 6px; }
    .help { font-size: 13px; color: #6b5f57; }
    @media (max-width: 600px) { .pub { grid-template-columns: 70px 1fr; } .pub img, .pub .noimg { width: 70px; height: 50px; } .pub .actions { grid-column: 1 / -1; } }
  </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>

<div class="wrap">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div>
      <h1 class="mb-1">Actualités</h1>
      <p class="help mb-0">Les publications s'affichent sur l'accueil et sur la page <a href="../actualites.php" target="_blank">Actualités</a>, avec les vidéos de la chaîne YouTube.</p>
    </div>
    <div class="d-flex gap-2">
      <form method="post" class="m-0">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="refresh_youtube">
        <button class="btn btn-outline-secondary"><i class="bi bi-youtube"></i> Actualiser les vidéos</button>
      </form>
      <a href="?new=1" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Nouvelle publication</a>
    </div>
  </div>

  <?php if ($msg): ?><div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div><?php endif; ?>

  <?php if ($form !== null): ?>
  <div class="card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Modifier la publication' : 'Nouvelle publication' ?></h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="orig_slug" value="<?= h($edit['slug'] ?? '') ?>">

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Titre *</label>
          <input name="title" class="form-control" required value="<?= h($form['title'] ?? '') ?>" placeholder="Ex. : Fin du gros œuvre sur le chantier de Limete">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Catégorie</label>
          <input name="category" class="form-control" list="cats" value="<?= h($form['category'] ?? '') ?>" placeholder="Réalisation, Chantier…">
          <datalist id="cats"><?php foreach ($cats as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Date de publication</label>
          <input type="date" name="date" class="form-control" value="<?= h($form['date'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="col-md-4 d-flex align-items-end gap-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="published" id="pub" value="1" <?= !isset($form['published']) || $form['published'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="pub">Publiée</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="featured" id="feat" value="1" <?= !empty($form['featured']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="feat">À la une</label>
          </div>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Résumé (chapeau)</label>
          <textarea name="excerpt" class="form-control" rows="2" placeholder="Une ou deux phrases qui donnent envie de lire."><?= h($form['excerpt'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Texte de l'article</label>
          <textarea name="content" class="form-control" rows="9" placeholder="Séparez les paragraphes par une ligne vide."><?= h(implode("\n\n", (array) ($form['content'] ?? []))) ?></textarea>
          <div class="help mt-1">Laissez une ligne vide entre deux paragraphes.</div>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Photos</label>
          <?php foreach ((array) ($form['images'] ?? []) as $k => $img): ?>
            <div class="imgrow">
              <img src="<?= h(img_src($img)) ?>" alt="">
              <div>
                <input type="hidden" name="img[<?= $k ?>]" value="<?= h($img) ?>">
                <input name="img_cap[<?= $k ?>]" class="form-control form-control-sm" placeholder="Légende (facultatif)" value="<?= h($form['captions'][$k] ?? '') ?>">
                <?php if ($k === 0): ?><div class="help mt-1">Photo principale (couverture)</div><?php endif; ?>
              </div>
              <label class="form-check-label small text-danger"><input type="checkbox" class="form-check-input" name="img_del[<?= $k ?>]" value="1"> Retirer</label>
            </div>
          <?php endforeach; ?>
          <input type="file" name="photos[]" class="form-control mt-2" accept="image/jpeg,image/png,image/webp" multiple>
          <div class="help mt-1">Vous pouvez sélectionner plusieurs photos à la fois (JPG, PNG ou WEBP, 10 Mo max chacune). La première photo sert de couverture.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Bouton (texte, facultatif)</label>
          <input name="cta_label" class="form-control" value="<?= h($form['cta_label'] ?? '') ?>" placeholder="Ex. : Demander un devis">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Bouton (lien)</label>
          <input name="cta_url" class="form-control" value="<?= h($form['cta_url'] ?? '') ?>" placeholder="contact.php, projects.php, #questionnaire…">
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-brand px-4"><?= $edit ? 'Enregistrer les modifications' : 'Publier' ?></button>
        <a href="actualites.php" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <div class="card">
    <?php if (!$pubs): ?>
      <p class="p-4 mb-0 help">Aucune publication pour l'instant. Cliquez sur « Nouvelle publication » pour commencer.</p>
    <?php endif; ?>
    <?php foreach ($pubs as $p): ?>
      <div class="pub">
        <?php if (!empty($p['images'][0])): ?><img src="<?= h(img_src($p['images'][0])) ?>" alt=""><?php else: ?><span class="noimg"></span><?php endif; ?>
        <div>
          <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
            <span class="badge badge-cat"><?= h($p['category'] ?? '') ?></span>
            <?php if (!empty($p['featured'])): ?><span class="badge text-bg-dark">À la une</span><?php endif; ?>
            <?php if (isset($p['published']) && !$p['published']): ?><span class="badge text-bg-secondary">Brouillon</span><?php endif; ?>
            <span class="help"><?= h(gr_actu_date_fr($p['date'] ?? '')) ?> · <?= count((array) ($p['images'] ?? [])) ?> photo(s)</span>
          </div>
          <strong><?= h($p['title'] ?? '') ?></strong>
        </div>
        <div class="actions d-flex gap-2">
          <a class="btn btn-sm btn-outline-secondary" href="../actualites.php?a=<?= urlencode($p['slug'] ?? '') ?>" target="_blank" title="Voir"><i class="bi bi-eye"></i></a>
          <a class="btn btn-sm btn-outline-primary" href="?edit=<?= urlencode($p['slug'] ?? '') ?>"><i class="bi bi-pencil"></i> Modifier</a>
          <form method="post" class="m-0" onsubmit="return confirm('Supprimer définitivement cette publication ?');">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="slug" value="<?= h($p['slug'] ?? '') ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
</body>
</html>
