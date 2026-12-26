<?php
/** Projets : modification des textes et des photos (refonte 12/2026) */
require_once __DIR__ . '/lib.php';
require_once GR_ROOT . '/config/config.php';
/** @var PDO $connexion */

$dirImg = GR_ROOT . '/assets/img/uploads/projects/';
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $connexion->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$project) { gr_flash('Projet introuvable.', 'error'); gr_redirect('add-project.php'); }

function project_images(PDO $c, int $id): array
{
    $s = $c->prepare('SELECT id, image_path FROM project_images WHERE project_id = ? ORDER BY id');
    $s->execute([$id]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gr_csrf_ok()) { gr_flash('Session expirée : rechargez la page.', 'error'); gr_redirect("edit-project.php?id=$id"); }
    $f = fn($k) => trim((string) ($_POST[$k] ?? ''));
    if ($f('title') === '' || $f('category') === '' || $f('description') === '') {
        gr_flash('Remplissez le titre, la catégorie et la description.', 'error');
        gr_redirect("edit-project.php?id=$id");
    }

    // 1. Textes
    $connexion->prepare('UPDATE projects SET category = ?, status = ?, title = ?, description = ?, location = ? WHERE id = ?')
        ->execute([$f('category'), $f('status') === 'acheve' ? 'acheve' : 'en_cours', $f('title'), $f('description'), $f('location'), $id]);

    // 2. Nouvelles photos
    [$saved, $refus] = gr_save_uploads($_FILES['photos'] ?? [], $dirImg);
    $ins = $connexion->prepare('INSERT INTO project_images (project_id, image_path) VALUES (?, ?)');
    foreach ($saved as $name) $ins->execute([$id, $name]);

    // 3. Photos à supprimer (ids de project_images, et/ou la couverture)
    $images = project_images($connexion, $id);
    $del = array_map('intval', (array) ($_POST['del'] ?? []));
    $delCover = !empty($_POST['del_cover']);
    $newCover = (string) ($_POST['cover'] ?? 'cover'); // "cover" ou "img-ID"
    $msgs = [];

    // Changement de couverture : échange avec la photo choisie
    if (preg_match('/^img-(\d+)$/', $newCover, $m)) {
        foreach ($images as $img) {
            if ((int) $img['id'] === (int) $m[1] && !in_array((int) $img['id'], $del, true)) {
                $connexion->prepare('UPDATE projects SET cover_image = ? WHERE id = ?')->execute([$img['image_path'], $id]);
                $connexion->prepare('UPDATE project_images SET image_path = ? WHERE id = ?')->execute([$project['cover_image'], $img['id']]);
                $msgs[] = 'Couverture changée.';
                // si l'ancienne couverture devait être supprimée, elle est maintenant à cet id
                if ($delCover) { $del[] = (int) $img['id']; $delCover = false; }
                break;
            }
        }
        $images = project_images($connexion, $id);
        $stmt->execute([$id]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    foreach ($images as $img) {
        if (!in_array((int) $img['id'], $del, true)) continue;
        $connexion->prepare('DELETE FROM project_images WHERE id = ? AND project_id = ?')->execute([$img['id'], $id]);
        $path = $dirImg . basename($img['image_path']);
        if (is_file($path)) @unlink($path);
    }

    if ($delCover) {
        $rest = project_images($connexion, $id);
        if (!$rest) {
            $msgs[] = "La couverture n'a pas été supprimée : un projet doit garder au moins une photo.";
        } else {
            $next = $rest[0];
            $connexion->prepare('UPDATE projects SET cover_image = ? WHERE id = ?')->execute([$next['image_path'], $id]);
            $connexion->prepare('DELETE FROM project_images WHERE id = ?')->execute([$next['id']]);
            $path = $dirImg . basename($project['cover_image']);
            if (is_file($path)) @unlink($path);
        }
    }

    $n = count($del) + ($delCover ? 1 : 0);
    $txt = 'Projet enregistré.';
    if ($saved) $txt .= ' ' . count($saved) . ' photo(s) ajoutée(s).';
    if ($n) $txt .= " $n photo(s) supprimée(s).";
    if ($refus) $txt .= " $refus fichier(s) refusé(s) (JPG, PNG ou WEBP, 10 Mo max).";
    gr_flash(trim($txt . ' ' . implode(' ', $msgs)), $refus ? 'warning' : 'success');
    gr_redirect("edit-project.php?id=$id");
}

$images = project_images($connexion, $id);
gr_admin_head('Modifier le projet', 'projets');
?>
<p><a href="add-project.php" class="help"><i class="bi bi-arrow-left"></i> Retour aux projets</a></p>
<form method="post" enctype="multipart/form-data">
  <?= gr_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="row g-4">
    <div class="col-xl-5">
      <div class="card p-3 vstack gap-3">
        <h2 class="card-h m-0">Informations</h2>
        <div>
          <label class="form-label" for="t">Titre du projet *</label>
          <input id="t" name="title" class="form-control" required value="<?= h($project['title']) ?>">
        </div>
        <div class="row g-2">
          <div class="col-7">
            <label class="form-label" for="c">Catégorie *</label>
            <input id="c" name="category" class="form-control" required value="<?= h($project['category']) ?>">
          </div>
          <div class="col-5">
            <label class="form-label" for="s">Statut *</label>
            <select id="s" name="status" class="form-select">
              <option value="en_cours" <?= $project['status'] !== 'acheve' ? 'selected' : '' ?>>En cours</option>
              <option value="acheve" <?= $project['status'] === 'acheve' ? 'selected' : '' ?>>Achevé</option>
            </select>
          </div>
        </div>
        <div>
          <label class="form-label" for="l">Localisation</label>
          <input id="l" name="location" class="form-control" value="<?= h($project['location'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label" for="d">Description *</label>
          <textarea id="d" name="description" class="form-control" rows="7" required><?= h($project['description']) ?></textarea>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card p-3">
        <h2 class="card-h">Photos (<?= count($images) + 1 ?>)</h2>
        <p class="help">Choisissez la photo de couverture, cochez « Supprimer » pour retirer une photo, puis enregistrez.</p>
        <div class="pgrid mb-3">
          <div class="pcell">
            <img src="<?= h(PROJECTS_IMG . $project['cover_image']) ?>" alt="">
            <span class="cover chip">Couverture</span>
            <div class="pbar">
              <label class="small"><input type="radio" name="cover" value="cover" checked> Couverture</label>
              <label class="del m-0 p-0"><input type="checkbox" name="del_cover" value="1" onchange="this.closest('.pcell').classList.toggle('is-del',this.checked)"> Suppr.</label>
            </div>
          </div>
          <?php foreach ($images as $img): ?>
            <div class="pcell">
              <img src="<?= h(PROJECTS_IMG . $img['image_path']) ?>" alt="" loading="lazy">
              <div class="pbar">
                <label class="small"><input type="radio" name="cover" value="img-<?= (int) $img['id'] ?>"> Couverture</label>
                <label class="del m-0 p-0"><input type="checkbox" name="del[]" value="<?= (int) $img['id'] ?>" onchange="this.closest('.pcell').classList.toggle('is-del',this.checked)"> Suppr.</label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <label class="form-label" for="ph">Ajouter des photos</label>
        <input id="ph" type="file" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple data-preview="prev">
        <div class="preview" id="prev"></div>
      </div>
    </div>
  </div>
  <div class="d-flex gap-2 mt-4">
    <button class="btn btn-brand px-4"><i class="bi bi-check-lg"></i> Enregistrer</button>
    <a href="add-project.php" class="btn btn-outline-secondary">Annuler</a>
    <a href="../projects.php#projet-<?= $id ?>" target="_blank" class="btn btn-outline-secondary ms-auto"><i class="bi bi-eye"></i> Voir sur le site</a>
  </div>
</form>
<?php gr_admin_foot();
