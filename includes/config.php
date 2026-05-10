<?php
// config.php - Inchangé
$host = 'localhost';
$dbname = 'banque';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("Erreur technique. Veuillez réessayer plus tard.");
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

require_once __DIR__ . '/logs_functions.php';

// Chargement du collecteur
$collect_file = __DIR__ . '/collect.php';
if (file_exists($collect_file)) {
    require_once $collect_file;
    error_log("CyberShield: collect.php chargé depuis " . $collect_file);
} else {
    error_log("CyberShield: collect.php non trouvé à " . $collect_file);
}

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);
define('SESSION_TIMEOUT', 3600);
define('PASSWORD_MIN_LENGTH', 8);
?>