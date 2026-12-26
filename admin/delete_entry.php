<?php
/** Suppression d'un message de contact ou d'un questionnaire (depuis le tableau de bord) */
require_once __DIR__ . '/lib.php';
require_once GR_ROOT . '/config/config.php';
/** @var PDO $connexion */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gr_csrf_ok()) gr_redirect('dashboard.php');

$type = $_POST['type'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
try {
    if ($id > 0 && $type === 'message') $connexion->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    if ($id > 0 && $type === 'questionnaire') $connexion->prepare('DELETE FROM questionnaire_submissions WHERE id = ?')->execute([$id]);
    gr_flash('Suppression effectuée.');
} catch (Exception $e) {
    error_log('delete_entry : ' . $e->getMessage());
    gr_flash('Erreur lors de la suppression.', 'error');
}
gr_redirect('dashboard.php' . ($type === 'questionnaire' ? '#questionnaires' : '#messages'));
