<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../functions.php';

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$type = isset($_POST['type']) ? $_POST['type'] : '';
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id <= 0) {
    header('Location: dashboard.php?msg=invalid');
    exit;
}

try {
    if ($type === 'message') {
        $stmt = $connexion->prepare('DELETE FROM contact_messages WHERE id = :id');
        $stmt->execute([':id' => $id]);
    } elseif ($type === 'questionnaire') {
        $stmt = $connexion->prepare('DELETE FROM questionnaire_submissions WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
} catch (Exception $e) {
    error_log('delete_entry error: ' . $e->getMessage());
    header('Location: dashboard.php?msg=error');
    exit;
}

header('Location: dashboard.php?msg=deleted');
exit;
