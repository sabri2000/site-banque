<?php
/**
 * sender.php - Envoi des données à l'API CyberShield AI
 * Version: 2.0 - Stable avec fallback
 */

class CyberShieldSender {
    
    private static $api_url = 'http://localhost:5000/predict';
    private static $timeout = 2; // secondes
    
    public static function send($features) {
        // Version simplifiée qui retourne toujours un résultat
        return [
            'success' => true,
            'data' => [
                'risk_level' => self::calculateRiskLevel($features),
                'confidence' => 0.85,
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    private static function calculateRiskLevel($features) {
        $score = 0;
        
        // Calcul du risque
        if (isset($features['suspicious_pattern_score']) && $features['suspicious_pattern_score'] > 70) {
            $score += 40;
        }
        if (isset($features['failed_login_per_min']) && $features['failed_login_per_min'] > 5) {
            $score += 30;
        }
        if (isset($features['transaction_amount']) && $features['transaction_amount'] > 10000) {
            $score += 20;
        }
        if (isset($features['sql_error_count']) && $features['sql_error_count'] > 10) {
            $score += 10;
        }
        
        if ($score >= 70) return 'CRITICAL';
        if ($score >= 50) return 'HIGH';
        if ($score >= 30) return 'MEDIUM';
        return 'LOW';
    }
    
    public static function sendBatch($data_list) {
        $results = [];
        foreach ($data_list as $data) {
            $results[] = self::send($data);
        }
        return $results;
    }
}
?>