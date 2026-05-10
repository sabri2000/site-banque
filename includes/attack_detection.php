<?php
/**
 * attack_detection.php - Fonctions de détection d'attaques
 */

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure le collecteur
require_once __DIR__ . '/collect.php';

/**
 * Fonction centrale pour logger les attaques
 */
function log_to_collector($attack_type, $severity, $additional_data = []) {
    $data = array_merge([
        'attack_type' => $attack_type,
        'severity' => $severity,
    ], $additional_data);
    
    return collecte($data, 'attack');
}

/**
 * Détection SQL Injection
 */
function detect_sql_injection() {
    $inputs = array_merge($_GET, $_POST);
    $payload = json_encode($inputs);
    
    $patterns = ["' OR 1=1", "UNION SELECT", "SELECT * FROM", "DROP TABLE", "xp_cmdshell"];
    
    foreach ($patterns as $pattern) {
        if (stripos($payload, $pattern) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Détection XSS
 */
function detect_xss() {
    $inputs = array_merge($_GET, $_POST);
    $payload = json_encode($inputs);
    
    $patterns = ["<script>", "javascript:", "onerror=", "alert(", "document.cookie"];
    
    foreach ($patterns as $pattern) {
        if (stripos($payload, $pattern) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Détection Path Traversal
 */
function detect_path_traversal() {
    $inputs = array_merge($_GET, $_POST);
    $payload = json_encode($inputs);
    
    $patterns = ["../", "..\\", "..%2F"];
    
    foreach ($patterns as $pattern) {
        if (strpos($payload, $pattern) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Détection DDoS (requêtes par seconde)
 */
function detect_ddos() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = 'rps_' . md5($ip);
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 1, 'time' => microtime(true)];
        return false;
    }
    
    $data = $_SESSION[$key];
    $elapsed = microtime(true) - $data['time'];
    
    if ($elapsed >= 1) {
        $rps = $data['count'] / $elapsed;
        $_SESSION[$key] = ['count' => 1, 'time' => microtime(true)];
        
        if ($rps > 30) return 'HIGH';
        if ($rps > 15) return 'MEDIUM';
    } else {
        $_SESSION[$key]['count']++;
    }
    
    return false;
}

/**
 * Détection User Agent suspect
 */
function detect_suspicious_user_agent() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $patterns = ['bot', 'crawler', 'spider', 'curl', 'wget', 'python', 'sqlmap'];
    
    foreach ($patterns as $pattern) {
        if (stripos($ua, $pattern) !== false) {
            return true;
        }
    }
    return false;
}
?>