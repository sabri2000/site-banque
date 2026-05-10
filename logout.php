<?php
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';

// Collecte avant destruction
collecte_page_view('logout');

if (isset($_SESSION['id'])) {
    log_auth('LOGOUT', $_SESSION['id'], true);
}

// Détruire la session
session_destroy();
header('Location: index.php');
exit();
?>