<?php
/** Projets : liste + ajout (refonte 12/2026) */
require_once __DIR__ . '/lib.php';
require_once GR_ROOT . '/config/config.php';
/** @var PDO $connexion */

$dirImg = GR_ROOT . '/assets/img/uploads/projects/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gr_csrf_ok()) { gr_flash('Session expirée : rechargez la page.', 'error'); gr_redirect('add-project.php'); }
    $f = fn($k) => trim((string) ($_POST[$k] ?? ''));
    $status = $f('status') === 'acheve' ? 'acheve' : 'en_cours';

    if ($f('title') === '' || $f('category') === '' || $f('description') === '') {
        gr_flash('Remplissez le titre, la catégorie et la description.', 'error');
        $_SESSION['gr_old'] = $_POST;
        gr_redirect('add-project.php#ajout');
    }

    [$saved, $refus] = gr_save_uploads($_FILES['photos'] ?? [], $dirImg);
    if (!$saved) {
        gr_flash($refus ? 'Photo(s) refusée(s) : uniquement JPG, PNG ou WEBP, 10 Mo max.' : 'Ajoutez au moins une photo (la première sert de couverture).', 'error');
        $_SESSION['gr_old'] = $_POST;
        gr_redirect('add-project.php#ajout');
    }

    $cover = array_shift($saved);
    $stmt = $connexion->prepare('INSERT INTO projects (category, status, title, description, location, cover_image, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$f('category'), $status, $f('title'), $f('description'), $f('location'), $cover]);
    $id = (int) $connexion->lastInsertId();
    $ins = $connexion->prepare('INSERT INTO project_images (project_id, image_path) VALUES (?, ?)');
    foreach ($saved as $name) $ins->execute([$id, $name]);

    gr_flash('Projet « ' . $f('title') . ' » ajouté avec ' . (count($saved) + 1) . ' photo(s).' . ($refus ? " $refus fichier(s) refusé(s)." : ''));
    gr_redirect('add-project.php');
}

$projects = $connexion->query('SELECT p.*, (SELECT COUNT(*) FROM project_images i WHERE i.project_id = p.id) AS nb FROM projects p ORDER BY p.created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
$cats = array_values(array_unique(array_filter(array_merge(['Construction', 'Rénovation', 'Télécom', 'Décoration', 'BTP'], array_column($projects, 'category')))));
$old = $_SESSION['gr_old'] ?? [];
unset($_SESSION['gr_old']);

gr_admin_head('Projets', 'projets');
?>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="card">
      <div class="p-3 pb-0 d-flex justify-content-between align-items-center">
        <h2 class="card-h">Projets en ligne (<?= count($projects) ?>)</h2>
        <a href="../projects.php" target="_blank" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-eye"></i> Voir la page</a>
      </div>
      <?php if (!$projects): ?><p class="help px-3">Aucun projet pour l'instant.</p><?php endif; ?>
      <div class="rows">
        <?php foreach ($projects as $p): ?>
          <div class="row-item">
            <img src="<?= h(PROJECTS_IMG . $p['cover_image']) ?>" alt="" onerror="this.style.visibility='hidden'">
            <div>
              <strong><?= h($p['title']) ?></strong>
              <div class="d-flex flex-wrap gap-1 mt-1">
                <span class="chip grey"><?= h($p['category']) ?></span>
                <span class="chip <?= $p['status'] === 'acheve' ? 'done' : 'prog' ?>"><?= $p['status'] === 'acheve' ? 'Achevé' : 'En cours' ?></span>
                <span class="help"><?= (int) $p['nb'] + 1 ?> photo(s)</span>
              </div>
            </div>
            <div class="acts">
              <a href="edit-project.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Modifier / photos</a>
              <form method="post" action="delete-project.php" data-confirm="Supprimer définitivement « <?= h($p['title']) ?> » et toutes ses photos ?">
                <?= gr_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-5" id="ajout">
    <div class="card p-3">
      <h2 class="card-h">Ajouter un projet</h2>
      <form method="post" enctype="multipart/form-data" class="vstack gap-3">
        <?= gr_csrf_field() ?>
        <div>
          <label class="form-label" for="t">Titre du projet *</label>
          <input id="t" name="title" class="form-control" required value="<?= h($old['title'] ?? '') ?>" placeholder="Ex. : Immeuble R+3 à Limete">
        </div>
        <div class="row g-2">
          <div class="col-7">
            <label class="form-label" for="c">Catégorie *</label>
            <input id="c" name="category" class="form-control" list="cats" required value="<?= h($old['category'] ?? '') ?>" placeholder="Construction…">
            <datalist id="cats"><?php foreach ($cats as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="col-5">
            <label class="form-label" for="s">Statut *</label>
            <select id="s" name="status" class="form-select">
              <option value="en_cours" <?= ($old['status'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
              <option value="acheve" <?= ($old['status'] ?? '') === 'acheve' ? 'selected' : '' ?>>Achevé</option>
            </select>
          </div>
        </div>
        <div>
          <label class="form-label" for="l">Localisation</label>
          <input id="l" name="location" class="form-control" value="<?= h($old['location'] ?? '') ?>" placeholder="Adresse, commune, ville">
        </div>
        <div>
          <label class="form-label" for="d">Description *</label>
          <textarea id="d" name="description" class="form-control" rows="5" required><?= h($old['description'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="form-label" for="ph">Photos * (plusieurs à la fois possible)</label>
          <input id="ph" type="file" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required data-preview="prev">
          <div class="preview" id="prev"></div>
          <div class="help mt-1">La première photo sert de couverture (modifiable ensuite). JPG, PNG ou WEBP, 10 Mo max chacune.</div>
        </div>
        <button class="btn btn-brand"><i class="bi bi-plus-lg"></i> Ajouter le projet</button>
      </form>
    </div>
  </div>
</div>
<?php gr_admin_foot();
