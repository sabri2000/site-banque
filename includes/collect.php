<?php
/**
 * collect.php - Collecteur de données CyberShield - Version améliorée
 */

// ============================================================================
// CONFIGURATION DE LA COLLECTE
// ============================================================================

class CyberShieldCollector {
    private static $instance = null;
    private $data_dir;
    private $csv_file;
    
    // 28 colonnes exactes
    private $headers = [
        'attack_type', 'timestamp', 'source_ip', 'target_url', 'requests_per_second',
        'bandwidth_kbps', 'response_time_ms', 'error_rate_5min', 'country_count',
        'affected_endpoint', 'parameter_name', 'http_method', 'sql_error_count',
        'response_size_variation', 'suspicious_pattern_score', 'geo_velocity_alerts',
        'failed_login_per_min', 'account_lockouts', 'critical_files_changed',
        'content_hash_change', 'file_modification', 'suspicious_file_uploads',
        'beneficiary_risk', 'payment_channel', 'transaction_amount', 'transaction_velocity',
        'device_fingerprint_change', 'severity'
    ];
    
    private function __construct() {
        $this->data_dir = __DIR__ . "/../data";
        $date = date('Y-m-d');
        $this->csv_file = $this->data_dir . "/collector_{$date}.csv";
        
        if (!is_dir($this->data_dir)) {
            mkdir($this->data_dir, 0777, true);
        }
        
        if (!file_exists($this->csv_file)) {
            $this->createCsvFile();
        }
    }
    
    private function createCsvFile() {
        $fp = fopen($this->csv_file, 'w');
        if ($fp) {
            fputcsv($fp, $this->headers, ';');
            fclose($fp);
            chmod($this->csv_file, 0666);
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function collect($data = [], $type = 'page_view') {
        try {
            $row = $this->buildRow($data, $type);
            $fp = fopen($this->csv_file, 'a');
            if ($fp) {
                fputcsv($fp, $row, ';');
                fflush($fp);
                fclose($fp);
                return true;
            }
        } catch (Exception $e) {
            error_log("CyberShield Collect Error: " . $e->getMessage());
        }
        return false;
    }
    
    private function buildRow($data, $type) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $url = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        $timestamp = date('Y-m-d H:i:s') . '.' . substr(microtime(), 2, 3);
        
        // ===== SMART SCORING AVEC ATTACK DETECTION =====
        // Si l'attaque a déjà été détectée par attack_detection.php
        if (isset($data['attack_type']) && $data['attack_type'] !== 'Normal') {
            $attack_type = $data['attack_type'];
            $severity = $data['severity'] ?? 'MEDIUM';
            $suspicious_score = $this->getScoreFromSeverity($severity);
        } 
        // Sinon, détection basée sur le type
        else {
            $attack_type = 'Normal';
            $severity = 'LOW';
            $suspicious_score = 0.05;
            
            if ($type === 'login' && isset($data['success']) && $data['success'] === false) {
                $attack_type = 'Brute Force';
                $severity = 'HIGH';
                $suspicious_score = 0.78;
            } elseif ($type === 'transaction') {
                $montant = $data['montant'] ?? 0;
                $attack_type = 'Transaction';
                if ($montant > 20000) {
                    $severity = 'CRITICAL';
                    $suspicious_score = 0.95;
                } elseif ($montant > 10000) {
                    $severity = 'HIGH';
                    $suspicious_score = 0.78;
                } elseif ($montant > 5000) {
                    $severity = 'MEDIUM';
                    $suspicious_score = 0.55;
                } else {
                    $severity = 'LOW';
                    $suspicious_score = 0.25;
                }
            } elseif ($type === '2fa' && isset($data['invalid']) && $data['invalid'] === true) {
                $attack_type = '2FA Bypass Attempt';
                $severity = 'HIGH';
                $suspicious_score = 0.82;
            }
        }
        
        return [
            $attack_type,
            $timestamp,
            $ip,
            substr($url, 0, 100),
            $this->calculateRPS(),
            rand(50, 5000),
            rand(20, 800),
            0.001,
            1,
            substr(basename($url), 0, 50),
            $this->getParameters(),
            $method,
            $data['sql_error_count'] ?? 0,
            0.01,
            $suspicious_score,
            0,
            $data['failed_logins'] ?? 0,
            0,
            0,
            0,
            0,
            0,
            $data['beneficiary_risk'] ?? 'Low',
            $data['payment_channel'] ?? 'web',
            round($data['montant'] ?? 0, 2),
            $data['velocity'] ?? 0,
            0,
            $severity
        ];
    }
    
    private function calculateRPS() {
        static $last_time = null, $count = 0;
        $now = microtime(true);
        
        if ($last_time === null) {
            $last_time = $now;
            return 1;
        }
        
        $count++;
        $diff = $now - $last_time;
        
        if ($diff >= 1) {
            $rps = $count / $diff;
            $last_time = $now;
            $count = 0;
            return round($rps, 2);
        }
        
        return round($count / max($diff, 0.001), 2);
    }
    
    private function getParameters() {
        if (empty($_REQUEST)) return 'none';
        $params = array_keys($_REQUEST);
        return implode('|', array_slice($params, 0, 3));
    }
    
    private function getScoreFromSeverity($severity) {
        switch ($severity) {
            case 'CRITICAL': return 0.95;
            case 'HIGH': return 0.78;
            case 'MEDIUM': return 0.55;
            default: return 0.20;
        }
    }
}

// ============================================================================
// FONCTIONS GLOBALES
// ============================================================================

function collecte($data = [], $type = 'page_view') {
    return CyberShieldCollector::getInstance()->collect($data, $type);
}

function collecte_page_view($page = '') {
    return collecte(['page' => $page], 'page_view');
}

function collecte_login($success, $username = '') {
    return collecte([
        'success' => $success,
        'username' => $username,
        'failed_logins' => $success ? 0 : 1,
    ], 'login');
}

function collecte_transaction($montant, $benef = '', $risk = 'Low') {
    return collecte([
        'montant' => $montant,
        'beneficiaire' => $benef,
        'beneficiary_risk' => $risk,
        'payment_channel' => 'virement',
    ], 'transaction');
}

function collecte_2fa($invalid, $code = '') {
    return collecte([
        'invalid' => $invalid,
        'code' => $code
    ], '2fa');
}

if (PHP_SAPI !== 'cli') {
    error_log("CyberShield: Collecteur chargé - Version finale");
}
?>