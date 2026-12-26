<?php
/** Projets : suppression d'un projet et de ses photos (formulaire POST protégé) */
require_once __DIR__ . '/lib.php';
require_once GR_ROOT . '/config/config.php';
/** @var PDO $connexion */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gr_csrf_ok()) {
    gr_flash('Suppression refusée : utilisez le bouton de la liste des projets.', 'error');
    gr_redirect('add-project.php');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $connexion->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$project) { gr_flash('Projet introuvable.', 'error'); gr_redirect('add-project.php'); }

$dir = GR_ROOT . '/assets/img/uploads/projects/';
$imgs = $connexion->prepare('SELECT image_path FROM project_images WHERE project_id = ?');
$imgs->execute([$id]);
$files = array_merge([$project['cover_image']], array_column($imgs->fetchAll(PDO::FETCH_ASSOC), 'image_path'));
foreach ($files as $f) {
    $p = $dir . basename((string) $f);
    if ($f && is_file($p)) @unlink($p);
}
$connexion->prepare('DELETE FROM project_images WHERE project_id = ?')->execute([$id]);
$connexion->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);

gr_flash('Projet « ' . $project['title'] . ' » supprimé.');
gr_redirect('add-project.php');
