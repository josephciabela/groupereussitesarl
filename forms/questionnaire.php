<?php
require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../functions.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Méthode non autorisée';
    exit;
}

$client_name = trim($_POST['client_name'] ?? '');
$client_email = trim($_POST['client_email'] ?? '');
$client_phone = trim($_POST['client_phone'] ?? '');

// Collect all POST data as payload
$payload = $_POST;

if (!$client_name) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Champs obligatoires manquants';
    exit;
}

$saved = inserer_questionnaire($client_name, $client_email, $client_phone, $payload);

header('Content-Type: text/plain; charset=utf-8');
if ($saved) {
    echo 'OK';
    exit;
} else {
    echo 'Erreur lors de l\'enregistrement';
    exit;
}
