<?php
session_start();
require_once __DIR__ . '/includes/collect.php';
// Détection SQL Injection
if (detect_sql_injection()) {
    log_to_collector('SQL Injection', 'CRITICAL', ['payload' => json_encode($_REQUEST)]);
    // Optionnel: bloquer ou logger uniquement
}

// Détection XSS
if (detect_xss()) {
    log_to_collector('XSS', 'HIGH', ['payload' => json_encode($_REQUEST)]);
}

// Détection Path Traversal
if (detect_path_traversal()) {
    log_to_collector('Path Traversal', 'HIGH', ['payload' => json_encode($_REQUEST)]);
}

// Détection DDoS
$ddos_severity = detect_ddos();
if ($ddos_severity) {
    log_to_collector('DDoS', $ddos_severity, ['rps' => 'high']);
}

// Détection User Agent suspect
if (detect_suspicious_user_agent()) {
    log_to_collector('Suspicious User Agent', 'MEDIUM', ['user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '']);
}

// Collecter la page normalement
collecte_page_view(basename(__FILE__, '.php'));
/**
 * logger.php - Collecte toutes les données d'une requête, les envoie à l'API de prédiction,
 * et enregistre une ligne complète au format du dataset coherent_dataset.csv.
 * Déclenche également des actions correctives en cas d'anomalie.
 *
 * À inclure en haut de chaque page du site Banque Unity.
 */

// --- Configuration ---
define('API_URL', 'http://127.0.0.1:5000/predict');   // URL de votre API Flask
define('CSV_FILE', __DIR__ . '/transactions.csv');    // Fichier CSV de sortie (format dataset)
define('DB_DSN', 'mysql:host=localhost;dbname=cybershield;charset=utf8');
define('DB_USER', 'root');
define('DB_PASS', '');                                 // À adapter

// --- Connexion à la base de données et création des tables si nécessaire ---
try {
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Création des tables auxiliaires si elles n'existent pas (pour stocker l'historique)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45),
            user_id INT NULL,
            timestamp DATETIME,
            endpoint VARCHAR(255),
            is_error TINYINT,
            country VARCHAR(2),
            response_size INT,
            response_time_ms INT
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45),
            user_id INT NULL,
            timestamp DATETIME,
            success TINYINT
        );
        CREATE TABLE IF NOT EXISTS account_lockouts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            ip VARCHAR(45),
            locked_at DATETIME,
            unlocked_at DATETIME NULL
        );
        
        CREATE TABLE IF NOT EXISTS device_fingerprints (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            fingerprint VARCHAR(32),
            first_seen DATETIME,
            last_seen DATETIME
        );
        CREATE TABLE IF NOT EXISTS endpoint_stats (
            endpoint VARCHAR(255),
            avg_response_size FLOAT,
            avg_response_time FLOAT,
            request_count INT,
            last_update DATETIME,
            PRIMARY KEY (endpoint)
        );
        CREATE TABLE IF NOT EXISTS file_integrity (
            file_path VARCHAR(255) PRIMARY KEY,
            file_hash VARCHAR(64),
            last_modified DATETIME
        );
        CREATE TABLE IF NOT EXISTS user_previous_country (
            user_id INT,
            country VARCHAR(2),
            last_seen DATETIME,
            PRIMARY KEY (user_id, country)
        );
    ");
} catch (PDOException $e) {
    error_log("Erreur de connexion DB: " . $e->getMessage());
    $pdo = null;
}

/**
 * Fonction principale de collecte et de prédiction.
 * @param string $action_type Type d'action (ex: 'Normal', 'Bruteforce', 'CardFraud', 'Defacement')
 * @param array $additional Données supplémentaires (ex: montant, bénéficiaire)
 * @return bool True si anomalie détectée, false sinon
 */
function logTransaction($action_type = 'Normal', $additional = []) {
    global $pdo;

    // ========== 1. Données de base de la requête ==========
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $url = $_SERVER['REQUEST_URI'] ?? '/';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $timestamp = date('Y-m-d H:i:s');
    $start = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    $end = microtime(true);
    $response_time_ms = round(($end - $start) * 1000);

    // Taille de la réponse (si le buffering de sortie est activé)
    $response_size = ob_get_length() ?: 0; // en octets
    $bandwidth_kbps = ($response_time_ms > 0) ? ($response_size * 8 / 1024) / ($response_time_ms / 1000) : 0;

    // ========== 2. Récupération de l'utilisateur connecté ==========
    
    $user_id = $_SESSION['id'] ?? null;

    // ========== 3. Géolocalisation (pays) de l'IP actuelle ==========
    // Utilisation d'une API gratuite (ip-api.com) avec cache court. En cas d'échec, on tire au hasard.
    $country = 'MR'; // défaut
    $geo_data = @json_decode(file_get_contents("http://ip-api.com/json/{$ip}?fields=countryCode"), true);
    if ($geo_data && $geo_data['countryCode']) {
        $country = $geo_data['countryCode'];
    }

    // ========== 4. Calcul des métriques nécessitant un historique (requêtes SQL) ==========
    if ($pdo) {
        // --- requests_per_second : nombre de requêtes de cette IP dans la dernière minute divisé par 60 ---
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM request_log WHERE ip = ? AND timestamp > DATE_SUB(NOW(), INTERVAL 1 MINUTE)");
        $stmt->execute([$ip]);
        $req_last_minute = $stmt->fetchColumn();
        $requests_per_second = $req_last_minute / 60;

        // --- error_rate_5min : proportion d'erreurs parmi les requêtes des 5 dernières minutes ---
        $stmt = $pdo->prepare("SELECT 
            SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as errors,
            COUNT(*) as total
            FROM request_log 
            WHERE ip = ? AND timestamp > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $stmt->execute([$ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $error_rate_5min = ($row['total'] > 0) ? $row['errors'] / $row['total'] : 0;

        // --- failed_login_per_min : pour cette IP, combien d'échecs dans la dernière minute ---
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND timestamp > DATE_SUB(NOW(), INTERVAL 1 MINUTE) AND success = 0");
        $stmt->execute([$ip]);
        $failed_login_per_min = $stmt->fetchColumn();

        // --- account_lockouts : 1 si le compte est actuellement verrouillé ---
        $account_lockouts = 0;
        if ($user_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM account_lockouts WHERE user_id = ? AND unlocked_at IS NULL");
            $stmt->execute([$user_id]);
            $account_lockouts = $stmt->fetchColumn() > 0 ? 1 : 0;
        }

        // --- transaction_velocity : somme des montants des dernières minutes pour cet utilisateur ---
        $transaction_velocity = 0;
        if ($user_id) {
            $stmt = $pdo->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND timestamp > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
            $stmt->execute([$user_id]);
            $transaction_velocity = $stmt->fetchColumn() ?: 0;
        }

        // --- Country_count : nombre de pays distincts pour cet utilisateur dans la dernière heure ---
        $country_count = 1;
        if ($user_id) {
            $stmt = $pdo->prepare("SELECT COUNT(DISTINCT country) FROM request_log WHERE user_id = ? AND timestamp > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $stmt->execute([$user_id]);
            $country_count = $stmt->fetchColumn() ?: 1;
        }

        // --- response_size_variation : rapport taille actuelle / taille moyenne pour cet endpoint ---
        $endpoint = $_SERVER['SCRIPT_NAME'] ?? $url;
        $stmt = $pdo->prepare("SELECT avg_response_size FROM endpoint_stats WHERE endpoint = ?");
        $stmt->execute([$endpoint]);
        $avg_size = $stmt->fetchColumn();
        if ($avg_size && $avg_size > 0) {
            $response_size_variation = $response_size / $avg_size;
        } else {
            $response_size_variation = 1.0; // première fois
        }
        // Mettre à jour les stats de l'endpoint (moyenne mobile)
        $stmt = $pdo->prepare("INSERT INTO endpoint_stats (endpoint, avg_response_size, avg_response_time, request_count, last_update)
                                VALUES (?, ?, ?, 1, NOW())
                                ON DUPLICATE KEY UPDATE
                                    avg_response_size = (avg_response_size * request_count + VALUES(avg_response_size)) / (request_count + 1),
                                    avg_response_time = (avg_response_time * request_count + VALUES(avg_response_time)) / (request_count + 1),
                                    request_count = request_count + 1,
                                    last_update = NOW()");
        $stmt->execute([$endpoint, $response_size, $response_time_ms]);

        // --- geo_velocity_alerts : vrai si l'utilisateur a changé de pays dans les 10 dernières minutes ---
        $geo_velocity_alerts = false;
        if ($user_id) {
            $stmt = $pdo->prepare("SELECT country, last_seen FROM user_previous_country WHERE user_id = ? ORDER BY last_seen DESC LIMIT 1");
            $stmt->execute([$user_id]);
            $last = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($last && $last['country'] != $country) {
                $time_diff = time() - strtotime($last['last_seen']);
                if ($time_diff < 600) { // moins de 10 minutes
                    $geo_velocity_alerts = true;
                }
            }
            // Enregistrer le pays actuel
            $stmt = $pdo->prepare("INSERT INTO user_previous_country (user_id, country, last_seen) VALUES (?, ?, NOW())
                                    ON DUPLICATE KEY UPDATE last_seen = NOW()");
            $stmt->execute([$user_id, $country]);
        }

        // --- sql_error_count : nombre d'erreurs SQL survenues pendant cette requête ---
        // On utilisera un compteur static incrémenté lors des exceptions PDO
        $sql_error_count = isset($GLOBALS['sql_error_count']) ? $GLOBALS['sql_error_count'] : 0;

    } else {
        // Si pas de base, valeurs par défaut
        $requests_per_second = 0;
        $error_rate_5min = 0;
        $failed_login_per_min = 0;
        $account_lockouts = 0;
        $transaction_velocity = 0;
        $country_count = 1;
        $response_size_variation = 1.0;
        $geo_velocity_alerts = false;
        $sql_error_count = 0;
    }

    // ========== 5. Données spécifiques à l'action ==========
    // suspicious_pattern_score : basé sur les paramètres (mots-clés SQL, longueur, etc.)
    $suspicious_score = 0;
    $input = array_merge($_GET, $_POST);
    foreach ($input as $key => $value) {
        if (is_string($value)) {
            if (preg_match('/(\bSELECT\b|\bUNION\b|\bDROP\b|\'|--)/i', $value)) {
                $suspicious_score += 0.3;
            }
            if (strlen($value) > 200) $suspicious_score += 0.2;
        }
    }
    $suspicious_score = min(1, $suspicious_score);

    // device_fingerprint_change : calcul d'une empreinte et comparaison
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $fingerprint = md5($ip . $user_agent . $accept . ($_COOKIE['PHPSESSID'] ?? ''));
    $device_fingerprint_change = false;
    if ($user_id && $pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM device_fingerprints WHERE user_id = ? AND fingerprint = ?");
        $stmt->execute([$user_id, $fingerprint]);
        if ($stmt->fetchColumn() == 0) {
            $device_fingerprint_change = true;
            $stmt = $pdo->prepare("INSERT INTO device_fingerprints (user_id, fingerprint, first_seen, last_seen) VALUES (?, ?, NOW(), NOW())");
            $stmt->execute([$user_id, $fingerprint]);
        } else {
            $stmt = $pdo->prepare("UPDATE device_fingerprints SET last_seen = NOW() WHERE user_id = ? AND fingerprint = ?");
            $stmt->execute([$user_id, $fingerprint]);
        }
    }

    // beneficiary_risk (pour les virements)
    $beneficiary_risk = 0;
    if (isset($_POST['beneficiary_rib'])) {
        $blacklist = ['FR123456789', 'FR987654321']; // à remplir
        if (in_array($_POST['beneficiary_rib'], $blacklist)) {
            $beneficiary_risk = 0.9;
        } else {
            $beneficiary_risk = 0.1;
        }
    }

    // Transaction_amount
    $transaction_amount = $_POST['amount'] ?? $additional['amount'] ?? 0;

    // payment_channel (toujours 'Web' pour le site)
    $payment_channel = 'Web';

    // ========== 6. Détection de défacement / modifications de fichiers ==========
    $critical_files_changed = 0;
    $content_hash_change = 0;
    $file_modification = 0;
    $suspicious_file_uploads = 0;

    // Vérifier les fichiers critiques (ex: index.php, config.php)
    $critical_paths = [__DIR__ . '/index.php', __DIR__ . '/config.php'];
    foreach ($critical_paths as $path) {
        if (file_exists($path)) {
            $current_hash = md5_file($path);
            // Lire le dernier hash connu depuis la table file_integrity
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT file_hash FROM file_integrity WHERE file_path = ?");
                $stmt->execute([$path]);
                $old_hash = $stmt->fetchColumn();
                if ($old_hash && $old_hash != $current_hash) {
                    $critical_files_changed = 1;
                    $content_hash_change = 1;
                    $file_modification = 1;
                }
                // Mettre à jour le hash
                $stmt = $pdo->prepare("INSERT INTO file_integrity (file_path, file_hash, last_modified) VALUES (?, ?, NOW())
                                        ON DUPLICATE KEY UPDATE file_hash = VALUES(file_hash), last_modified = NOW()");
                $stmt->execute([$path, $current_hash]);
            }
        }
    }

    // Détection d'upload suspect
    if (!empty($_FILES)) {
        foreach ($_FILES as $file) {
            $name = $file['name'];
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['php', 'php5', 'phtml', 'exe', 'sh'])) {
                $suspicious_file_uploads = 1;
                break;
            }
        }
    }

    // ========== 7. Construction du tableau de données à envoyer à l'API ==========
    $api_data = [
        'requests_per_second' => $requests_per_second,
        'bandwidth_kbps' => $bandwidth_kbps,
        'response_time_ms' => $response_time_ms,
        'error_rate_5min' => $error_rate_5min,
        'failed_login_per_min' => $failed_login_per_min,
        'account_lockouts' => $account_lockouts,
        'transaction_amount' => $transaction_amount,
        'transaction_velocity' => $transaction_velocity,
        'suspicious_pattern_score' => $suspicious_score,
        'geo_velocity_alerts' => $geo_velocity_alerts,
        'sql_error_count' => $sql_error_count
    ];

    // ========== 8. Appel à l'API Flask ==========
    $ch = curl_init(API_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($api_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 500); // timeout 500 ms
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $severity = 'Low';
    $is_anomaly = false;

    if ($http_code == 200) {
        $result = json_decode($response, true);
        $severity = $result['risk_level'] ?? 'Low';
        $is_anomaly = $result['is_anomaly'] ?? false;
    }

    // ========== 9. Construction de la ligne CSV (format dataset) ==========
    $csv_data = [
        'attack_type' => $action_type,
        'Timestamp' => $timestamp,
        'Source_ip' => $ip,
        'Target_url' => $url,
        'requests_per_second' => $requests_per_second,
        'bandwidth_kbps' => $bandwidth_kbps,
        'response_time_ms' => $response_time_ms,
        'error_rate_5min' => $error_rate_5min,
        'Country_count' => $country_count,
        'affected_endpoint' => $_SERVER['SCRIPT_NAME'] ?? $url,
        'parameter_name' => implode(',', array_keys($_POST)) ?: '',
        'http_method' => $method,
        'sql_error_count' => $sql_error_count,
        'response_size_variation' => $response_size_variation,
        'suspicious_pattern_score' => $suspicious_score,
        'geo_velocity_alerts' => $geo_velocity_alerts ? 1 : 0,
        'failed_login_per_min' => $failed_login_per_min,
        'account_lockouts' => $account_lockouts,
        'critical_files_changed' => $critical_files_changed,
        'Content_hash_change' => $content_hash_change,
        'File_modification' => $file_modification,
        'suspicious_file_uploads' => $suspicious_file_uploads,
        'beneficiary_risk' => $beneficiary_risk,
        'payment_channel' => $payment_channel,
        'Transaction_amount' => $transaction_amount,
        'transaction_velocity' => $transaction_velocity,
        'device_fingerprint_change' => $device_fingerprint_change ? 1 : 0,
        'severity' => $severity
    ];

    // ========== 10. Écriture dans le fichier CSV ==========
    $file_exists = file_exists(CSV_FILE);
    $fp = fopen(CSV_FILE, 'a');
    if ($fp && flock($fp, LOCK_EX)) {
        if (!$file_exists) {
            // Écrire l'en-tête avec les noms de colonnes du dataset
            fputcsv($fp, array_keys($csv_data));
        }
        fputcsv($fp, $csv_data);
        flock($fp, LOCK_UN);
        fclose($fp);
    } else {
        error_log("Impossible d'écrire dans le fichier CSV");
    }

    // ========== 11. Enregistrement dans les tables d'historique ==========
    if ($pdo) {
        $is_error = (http_response_code() >= 400) ? 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO request_log (ip, user_id, timestamp, endpoint, is_error, country, response_size, response_time_ms)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$ip, $user_id, $timestamp, $_SERVER['SCRIPT_NAME'], $is_error, $country, $response_size, $response_time_ms]);

        if (isset($_POST['amount']) && $user_id) {
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, timestamp, amount, beneficiary_rib) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $timestamp, $transaction_amount, $_POST['beneficiary_rib'] ?? null]);
        }
    }

    // ========== 12. Correction automatique si anomalie détectée ==========
    if ($is_anomaly) {
        // Bloquer l'IP
        file_put_contents(__DIR__ . '/blocked_ips.txt', $ip . PHP_EOL, FILE_APPEND);

        // Verrouiller le compte utilisateur
        if ($user_id && $pdo) {
            $stmt = $pdo->prepare("INSERT INTO account_lockouts (user_id, ip, locked_at) VALUES (?, ?, NOW())");
            $stmt->execute([$user_id, $ip]);
        }
    }

    return $is_anomaly;
}

// Gestionnaire d'erreur pour compter les erreurs SQL
set_exception_handler(function($e) {
    if ($e instanceof PDOException) {
        $GLOBALS['sql_error_count'] = ($GLOBALS['sql_error_count'] ?? 0) + 1;
    }
    throw $e; // relancer pour traitement normal
});
?>