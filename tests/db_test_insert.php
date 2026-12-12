<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../functions.php';

echo "Testing DB connection...\n";
if (empty($connexion)) {
    echo "NO CONNECTION\n";
    exit(1);
}

echo "Connection OK\n";

$ok = inserer_contact('Test User','+243700000000','test@example.com','Ceci est un message de test');
if ($ok) {
    echo "Insert OK\n";
    exit(0);
} else {
    echo "Insert FAILED\n";
    exit(2);
}
