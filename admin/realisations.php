<?php
/**
 * Galerie « Nos réalisations » de la page d'accueil.
 * La liste des photos (et leur ordre) est enregistrée dans data/realisations.json.
 * Les nouvelles photos vont dans assets/img/uploads/realisations/.
 */
require_once __DIR__ . '/lib.php';

$rel = 'assets/img/uploads/realisations/';
$dir = GR_ROOT . '/' . $rel;
$items = gr_realisations();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gr_csrf_ok()) { gr_flash('Session expirée : rechargez la page.', 'error'); gr_redirect('realisations.php'); }
    $action = $_POST['action'] ?? '';
    $i = (int) ($_POST['i'] ?? -1);

    if ($action === 'upload') {
        [$saved, $refus] = gr_save_uploads($_FILES['photos'] ?? [], $dir);
        $first = !empty($_POST['position']) && $_POST['position'] === 'debut';
        $new = array_map(function ($n) use ($rel) { return ['src' => $rel . $n, 'caption' => '']; }, $saved);
        $items = $first ? array_merge($new, $items) : array_merge($items, $new);
        if ($saved && gr_json_write(GR_REAL_FILE, $items)) {
            gr_flash(count($saved) . ' photo(s) ajoutée(s).' . ($refus ? " $refus fichier(s) refusé(s) (format JPG, PNG ou WEBP, 10 Mo max)." : ''));
        } elseif (!$saved) {
            gr_flash($refus ? 'Fichier(s) refusé(s) : uniquement JPG, PNG ou WEBP, 10 Mo max.' : 'Choisissez au moins une photo.', 'error');
        } else {
            gr_flash("Impossible d'écrire dans data/realisations.json (droits du dossier data).", 'error');
        }
    }

    if (isset($items[$i]) && in_array($action, ['up', 'down', 'delete', 'caption'], true)) {
        if ($action === 'up' && $i > 0) { [$items[$i - 1], $items[$i]] = [$items[$i], $items[$i - 1]]; }
        if ($action === 'down' && $i < count($items) - 1) { [$items[$i + 1], $items[$i]] = [$items[$i], $items[$i + 1]]; }
        if ($action === 'caption') { $items[$i]['caption'] = trim((string) ($_POST['caption'] ?? '')); }
        if ($action === 'delete') {
            $src = $items[$i]['src'];
            array_splice($items, $i, 1);
            // On n'efface du disque que les photos envoyées depuis l'admin
            if (strpos($src, $rel) === 0 && strpos($src, '..') === false) @unlink(GR_ROOT . '/' . $src);
        }
        gr_json_write(GR_REAL_FILE, $items)
            ? gr_flash($action === 'delete' ? 'Photo retirée de la galerie.' : 'Galerie mise à jour.')
            : gr_flash("Impossible d'écrire dans data/realisations.json (droits du dossier data).", 'error');
    }
    gr_redirect('realisations.php' . (in_array($action, ['up', 'down'], true) ? '#p' . max(0, $action === 'up' ? $i - 1 : $i + 1) : ''));
}

gr_admin_head('Nos réalisations', 'realisations');
?>
<div class="card p-3 mb-4">
  <h2 class="card-h">Ajouter des photos</h2>
  <form method="post" enctype="multipart/form-data" class="row g-3 align-items-end">
    <?= gr_csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="col-md-6">
      <label class="form-label" for="ph">Photos (plusieurs à la fois possible)</label>
      <input id="ph" type="file" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required data-preview="prev">
      <div class="preview" id="prev"></div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="pos">Placer</label>
      <select id="pos" name="position" class="form-select">
        <option value="fin">à la fin</option>
        <option value="debut">au début</option>
      </select>
    </div>
    <div class="col-md-3"><button class="btn btn-brand w-100"><i class="bi bi-upload"></i> Ajouter</button></div>
  </form>
  <p class="help mt-2 mb-0">JPG, PNG ou WEBP, 10 Mo max par photo. Format paysage conseillé.</p>
</div>

<div class="card p-3">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h2 class="card-h m-0">Photos affichées sur l'accueil (<?= count($items) ?>)</h2>
    <a href="../index.php#services" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Voir sur le site</a>
  </div>
  <?php if (!$items): ?>
    <p class="help m-0">La galerie est vide : la section « Nos réalisations » est masquée sur le site tant qu'il n'y a pas de photo.</p>
  <?php endif; ?>
  <div class="pgrid">
    <?php foreach ($items as $k => $it): ?>
      <div class="pcell" id="p<?= $k ?>">
        <span class="num"><?= $k + 1 ?></span>
        <img src="../<?= h($it['src']) ?>" alt="" loading="lazy">
        <form method="post" class="px-2 pt-2">
          <?= gr_csrf_field() ?><input type="hidden" name="action" value="caption"><input type="hidden" name="i" value="<?= $k ?>">
          <input name="caption" class="form-control form-control-sm" placeholder="Légende (facultatif)" value="<?= h($it['caption'] ?? '') ?>" onchange="this.form.submit()">
        </form>
        <div class="pbar">
          <div class="d-flex gap-1">
            <form method="post"><?= gr_csrf_field() ?><input type="hidden" name="action" value="up"><input type="hidden" name="i" value="<?= $k ?>">
              <button class="btn btn-sm btn-light" <?= $k === 0 ? 'disabled' : '' ?> title="Avancer"><i class="bi bi-arrow-left"></i></button></form>
            <form method="post"><?= gr_csrf_field() ?><input type="hidden" name="action" value="down"><input type="hidden" name="i" value="<?= $k ?>">
              <button class="btn btn-sm btn-light" <?= $k === count($items) - 1 ? 'disabled' : '' ?> title="Reculer"><i class="bi bi-arrow-right"></i></button></form>
          </div>
          <form method="post" data-confirm="Retirer cette photo de la galerie ?"><?= gr_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="i" value="<?= $k ?>">
            <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php gr_admin_foot();
