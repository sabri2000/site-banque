<?php
// check_config.php
require_once 'includes/config.php';

echo "<h1>✅ Configuration CyberShield - Vérification</h1>";

// 1. Vérifier la base
echo "<h2>Base de données:</h2>";
try {
    $stmt = $pdo->query("SELECT DATABASE()");
    $db = $stmt->fetchColumn();
    echo "<p style='color:green'>✓ Connecté à: <strong>$db</strong></p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Erreur: " . $e->getMessage() . "</p>";
}

// 2. Vérifier les tables
echo "<h2>Tables:</h2>";
$tables = ['users', 'compte', 'cartes', 'transactions', 'page_views'];
echo "<ul>";
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<li style='color:green'>✓ $table</li>";
        } else {
            echo "<li style='color:orange'>⚠ $table (manquante)</li>";
        }
    } catch (Exception $e) {
        echo "<li style='color:red'>✗ $table - Erreur</li>";
    }
}
echo "</ul>";

// 3. Vérifier la session
echo "<h2>Session:</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Statut: " . (isset($_SESSION['id']) ? "Utilisateur connecté" : "Utilisateur non connecté") . "</p>";

// 4. Vérifier les fonctions
echo "<h2>Fonctions:</h2>";
$functions = ['log_security', 'log_auth', 'log_error', 'collecte_page_view'];
echo "<ul>";
foreach ($functions as $func) {
    if (function_exists($func)) {
        echo "<li style='color:green'>✓ $func()</li>";
    } else {
        echo "<li style='color:orange'>⚠ $func() (non définie)</li>";
    }
}
echo "</ul>";
?>