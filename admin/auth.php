<?php
/**
 * Protection des pages d'administration (ajout 12/2026).
 * À inclure en tout début de page : redirige vers login.php
 * si l'administrateur n'est pas connecté.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}
