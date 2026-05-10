<?php
// ============================================
// 1. DÉMARRER LA SESSION ET INCLUDES OBLIGATOIRES
// ============================================
session_start();

require_once __DIR__ . '/includes/attack_detection.php';
require_once __DIR__ . '/includes/collect.php';
require_once 'includes/config.php';

// ============================================
// 2. DÉTECTIONS DE SÉCURITÉ (après includes)
// ============================================

// Détection SQL Injection
if (function_exists('detect_sql_injection') && detect_sql_injection()) {
    log_to_collector('SQL Injection', 'CRITICAL', ['payload' => json_encode($_REQUEST)]);
}

// Détection XSS
if (function_exists('detect_xss') && detect_xss()) {
    log_to_collector('XSS', 'HIGH', ['payload' => json_encode($_REQUEST)]);
}

// Détection Path Traversal
if (function_exists('detect_path_traversal') && detect_path_traversal()) {
    log_to_collector('Path Traversal', 'HIGH', ['payload' => json_encode($_REQUEST)]);
}

// Détection DDoS
if (function_exists('detect_ddos')) {
    $ddos_severity = detect_ddos();
    if ($ddos_severity) {
        log_to_collector('DDoS', $ddos_severity, ['rps' => 'high']);
    }
}

// Détection User Agent suspect
if (function_exists('detect_suspicious_user_agent') && detect_suspicious_user_agent()) {
    log_to_collector('Suspicious User Agent', 'MEDIUM', ['user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '']);
}

// Collecter la page normalement
if (function_exists('collecte_page_view')) {
    collecte_page_view(basename(__FILE__, '.php'));
}

// ============================================
// INITIALISATION DES STATISTIQUES DE FRAUDE
// ============================================
if (!isset($_SESSION['fraud_stats'])) {
    $_SESSION['fraud_stats'] = [
        'transfer_count' => 0,
        'last_transfer_time' => 0,
        'recipients' => [],
        'failed_attempts' => 0,
        'total_amount_today' => 0
    ];
}

// ============================================
// 3. VÉRIFICATION DE CONNEXION
// ============================================
if (!isset($_SESSION['id'])) {
    if (function_exists('log_security')) {
        log_security('UNAUTHORIZED_TRANSFER_ATTEMPT', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'session_id' => session_id()
        ]);
    }
    header('Location: login.php');
    exit();
}

// ============================================
// 4. VARIABLES ET TRAITEMENT DU FORMULAIRE
// ============================================
$nom_benificiaire_error = "";
$prenom_benificiaire_error = "";
$RIB_error = "";
$montant_error = "";

// Initialisation des variables de fraude
$fraud_score = 0;
$fraud_alerts = [];
$fraud_level = 'LOW';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $expediteur_id = $_SESSION['id'];
    $nom_benificiaire = trim($_POST['nom_benificiaire']);
    $prenom_benificiaire = trim($_POST['prenom_benificiaire']);
    $RIB = trim($_POST['RIB']);
    $montant_input = $_POST['montant'];

    // LOG TENTATIVE DE VIREMENT
    if (function_exists('log_security')) {
        log_security('TRANSFER_ATTEMPT_STARTED', [
            'user_id' => $expediteur_id,
            'amount_input' => $montant_input,
            'recipient_name' => $nom_benificiaire . ' ' . $prenom_benificiaire,
            'rib_partial' => substr($RIB, -4) . '****'
        ]);
    }

    // VALIDATION NOM
    if (empty($nom_benificiaire) || strlen(trim($nom_benificiaire)) < 2 || 
        !preg_match("/^[a-zA-ZÀ-ÿ\s\-]{2,50}$/", $nom_benificiaire)) {
        $nom_benificiaire_error = "Le format du nom n'est pas valide";
        if (function_exists('log_security')) {
            log_security('TRANSFER_INVALID_NAME', [
                'user_id' => $expediteur_id,
                'name_input' => substr($nom_benificiaire, 0, 3) . '***'
            ]);
        }
    }
    
    // VALIDATION PRÉNOM
    if (empty($prenom_benificiaire) || strlen(trim($prenom_benificiaire)) < 2 || 
        !preg_match("/^[a-zA-ZÀ-ÿ\s\-]{2,50}$/", $prenom_benificiaire)) {
        $prenom_benificiaire_error = "Le format du prénom n'est pas valide";
        if (function_exists('log_security')) {
            log_security('TRANSFER_INVALID_SURNAME', [
                'user_id' => $expediteur_id,
                'surname_input' => substr($prenom_benificiaire, 0, 3) . '***'
            ]);
        }
    }

    // VALIDATION RIB
    if (empty($RIB) || strlen(trim($RIB)) !== 24 || !ctype_digit($RIB)) {
        $RIB_error = "Le RIB doit contenir exactement 24 chiffres";
        if (function_exists('log_security')) {
            log_security('TRANSFER_INVALID_RIB_FORMAT', [
                'user_id' => $expediteur_id,
                'rib_length' => strlen($RIB)
            ]);
        }
    }

    // VALIDATION MONTANT
    if (empty($montant_input)) {
        $montant_error = "Le montant est obligatoire";
        if (function_exists('log_security')) {
            log_security('TRANSFER_EMPTY_AMOUNT', ['user_id' => $expediteur_id]);
        }
    } elseif (!is_numeric(str_replace(',', '.', $montant_input))) {
        $montant_error = "Le montant n'est pas valide";
        if (function_exists('log_security')) {
            log_security('TRANSFER_INVALID_AMOUNT_FORMAT', [
                'user_id' => $expediteur_id,
                'amount_input' => $montant_input
            ]);
        }
    } else {
        $montant = floatval(str_replace(',', '.', $montant_input));
        if ($montant <= 0) {
            $montant_error = "Le montant doit être supérieur à 0";
            if (function_exists('log_security')) {
                log_security('TRANSFER_ZERO_AMOUNT', [
                    'user_id' => $expediteur_id,
                    'amount' => $montant
                ]);
            }
        }
    }
    
    // ============================================
    // DÉTECTION DE FRAUDE (SEULEMENT SI MONTANT VALIDE)
    // ============================================
    if (empty($montant_error) && isset($montant) && $montant > 0) {
        
        // FRAUDE 1: MONTANT ANORMAL
        if ($montant > 5000) {
            $fraud_score += 40;
            $fraud_alerts[] = "Montant très élevé: {$montant}€";
            log_to_collector('Fraud Transfer', 'CRITICAL', [
                'user_id' => $expediteur_id,
                'amount' => $montant,
                'reason' => 'HIGH_AMOUNT'
            ]);
        } elseif ($montant > 2000) {
            $fraud_score += 20;
            $fraud_alerts[] = "Montant élevé: {$montant}€";
            log_to_collector('Fraud Transfer', 'HIGH', [
                'user_id' => $expediteur_id,
                'amount' => $montant,
                'reason' => 'MEDIUM_HIGH_AMOUNT'
            ]);
        }
        
        // FRAUDE 2: VITESSE DE TRANSACTION
        $current_time = time();
        $time_since_last = $current_time - $_SESSION['fraud_stats']['last_transfer_time'];
        
        if ($time_since_last < 60 && $_SESSION['fraud_stats']['last_transfer_time'] > 0) {
            $fraud_score += 30;
            $fraud_alerts[] = "Virement trop rapide: {$time_since_last} secondes";
            log_to_collector('Fraud Transfer', 'HIGH', [
                'user_id' => $expediteur_id,
                'time_gap' => $time_since_last,
                'reason' => 'HIGH_VELOCITY'
            ]);
        }
        
        // FRAUDE 3: TROP DE VIREMENTS
        $_SESSION['fraud_stats']['transfer_count']++;
        
        if ($_SESSION['fraud_stats']['transfer_count'] > 5) {
            $fraud_score += 25;
            $fraud_alerts[] = "Trop de virements: {$_SESSION['fraud_stats']['transfer_count']} en session";
            log_to_collector('Fraud Transfer', 'HIGH', [
                'user_id' => $expediteur_id,
                'count' => $_SESSION['fraud_stats']['transfer_count'],
                'reason' => 'EXCESSIVE_TRANSFERS'
            ]);
        }
        
        // FRAUDE 4: PLUSIEURS BÉNÉFICIAIRES
        $rib_hash = md5($RIB);
        if (!in_array($rib_hash, $_SESSION['fraud_stats']['recipients'])) {
            $_SESSION['fraud_stats']['recipients'][] = $rib_hash;
        }
        
        if (count($_SESSION['fraud_stats']['recipients']) > 3) {
            $fraud_score += 35;
            $fraud_alerts[] = "Virement vers plusieurs comptes différents";
            log_to_collector('Fraud Transfer', 'CRITICAL', [
                'user_id' => $expediteur_id,
                'unique_recipients' => count($_SESSION['fraud_stats']['recipients']),
                'reason' => 'MULTIPLE_RECIPIENTS'
            ]);
        }
        
        // FRAUDE 5: MONTANT TOTAL JOURNALIER
        $_SESSION['fraud_stats']['total_amount_today'] += $montant;
        
        if ($_SESSION['fraud_stats']['total_amount_today'] > 10000) {
            $fraud_score += 40;
            $fraud_alerts[] = "Montant total journalier dépassé: {$_SESSION['fraud_stats']['total_amount_today']}€";
            log_to_collector('Fraud Transfer', 'CRITICAL', [
                'user_id' => $expediteur_id,
                'daily_total' => $_SESSION['fraud_stats']['total_amount_today'],
                'reason' => 'DAILY_LIMIT_EXCEEDED'
            ]);
        } elseif ($_SESSION['fraud_stats']['total_amount_today'] > 5000) {
            $fraud_score += 20;
            $fraud_alerts[] = "Montant total journalier élevé: {$_SESSION['fraud_stats']['total_amount_today']}€";
        }
        
        // FRAUDE 6: HORAIRE SUSPECT
        $current_hour = date('H');
        if ($current_hour >= 23 || $current_hour <= 5) {
            $fraud_score += 25;
            $fraud_alerts[] = "Transaction nocturne suspecte à {$current_hour}h";
            log_to_collector('Fraud Transfer', 'MEDIUM', [
                'user_id' => $expediteur_id,
                'hour' => $current_hour,
                'reason' => 'NIGHT_TRANSACTION'
            ]);
        }
        
        // MISE À JOUR STATS
        $_SESSION['fraud_stats']['last_transfer_time'] = $current_time;
    }

    // VÉRIFICATION DESTINATAIRE (uniquement si RIB est valide)
    $id_Destinataire = null;
    
    // FRAUDE 7: BÉNÉFICIAIRE INCONNU (avant vérification)
    if (empty($RIB_error) && empty($nom_benificiaire_error) && empty($prenom_benificiaire_error)) {
        $stmt_check_beneficiary = $pdo->prepare("SELECT COUNT(*) FROM users WHERE nom_proprietaire = ? AND prenom_proprietaire = ?");
        $stmt_check_beneficiary->execute([$nom_benificiaire, $prenom_benificiaire]);
        $beneficiary_exists = $stmt_check_beneficiary->fetchColumn();
        
        if (!$beneficiary_exists && $beneficiary_exists !== null) {
            $fraud_score += 30;
            $fraud_alerts[] = "Bénéficiaire inconnu dans le système";
            log_to_collector('Fraud Transfer', 'HIGH', [
                'user_id' => $expediteur_id,
                'beneficiary_name' => $nom_benificiaire . ' ' . $prenom_benificiaire,
                'reason' => 'UNKNOWN_BENEFICIARY'
            ]);
        }
    }
    
    if (empty($RIB_error) && empty($nom_benificiaire_error) && empty($prenom_benificiaire_error)) {
        
        $verifie_destinataire = "SELECT u.id, c.id_user 
                                FROM users u 
                                JOIN compte c ON u.id = c.id_user 
                                WHERE c.RIB = ? 
                                AND u.nom_proprietaire = ? 
                                AND u.prenom_proprietaire = ?";
        $stmt_verif = $pdo->prepare($verifie_destinataire);
        $stmt_verif->execute([$RIB, $nom_benificiaire, $prenom_benificiaire]);
        $destinataire_data = $stmt_verif->fetch(PDO::FETCH_ASSOC);
        
        if (!$destinataire_data) {
            $RIB_error = "Aucun compte ne correspond aux informations fournies (RIB, nom et prénom)";
            if (function_exists('log_security')) {
                log_security('TRANSFER_INVALID_RECIPIENT', [
                    'user_id' => $expediteur_id,
                    'rib_partial' => substr($RIB, -4) . '****',
                    'recipient_name' => $nom_benificiaire . ' ' . $prenom_benificiaire
                ]);
            }
        } else {
            $id_Destinataire = $destinataire_data['id'];
            
            $sql_rib_expediteur = "SELECT RIB FROM compte WHERE id_user = ?";
            $stmt_rib = $pdo->prepare($sql_rib_expediteur);
            $stmt_rib->execute([$expediteur_id]);
            $rib_expediteur = $stmt_rib->fetch(PDO::FETCH_ASSOC);
            
            if ($rib_expediteur && $rib_expediteur['RIB'] === $RIB) {
                $RIB_error = "Vous ne pouvez pas faire un virement vers votre propre compte";
                if (function_exists('log_security')) {
                    log_security('TRANSFER_SELF_ATTEMPT', ['user_id' => $expediteur_id]);
                }
            }
        }
    }

    // VÉRIFICATION SOLDE
    if (empty($montant_error) && isset($montant)) {
        $sql_solde_expediteur = "SELECT solde FROM compte WHERE id_user = ?";
        $stmt_solde_expediteur = $pdo->prepare($sql_solde_expediteur);
        $stmt_solde_expediteur->execute([$expediteur_id]);
        $solde_expediteur = $stmt_solde_expediteur->fetch(PDO::FETCH_ASSOC);
        
        if ($solde_expediteur && $solde_expediteur['solde'] < $montant) {
            $montant_error = "Solde insuffisant. Votre solde: " . 
                            number_format($solde_expediteur['solde'], 2, ',', ' ') . " €";
            if (function_exists('log_security')) {
                log_security('TRANSFER_INSUFFICIENT_BALANCE', [
                    'user_id' => $expediteur_id,
                    'current_balance' => $solde_expediteur['solde'],
                    'attempted_amount' => $montant
                ]);
            }
        }
    }
    
    // ============================================
    // DÉCISION FRAUDE - BLOCAGE SI CRITIQUE
    // ============================================
    if ($fraud_score >= 70) {
        $fraud_level = 'CRITICAL';
        $_SESSION['fraud_blocked'] = true;
        $_SESSION['fraud_reason'] = implode(', ', $fraud_alerts);
        $montant_error = "Transaction bloquée pour suspicion de fraude. Veuillez contacter votre conseiller.";
        
        log_to_collector('Fraud Transfer', 'CRITICAL', [
            'user_id' => $expediteur_id,
            'amount' => $montant ?? 0,
            'fraud_score' => $fraud_score,
            'alerts' => $fraud_alerts,
            'is_blocked' => true
        ]);
    } elseif ($fraud_score >= 40) {
        $fraud_level = 'HIGH';
        log_to_collector('Fraud Transfer', 'HIGH', [
            'user_id' => $expediteur_id,
            'amount' => $montant ?? 0,
            'fraud_score' => $fraud_score,
            'alerts' => $fraud_alerts
        ]);
    } elseif ($fraud_score >= 20) {
        $fraud_level = 'MEDIUM';
        log_to_collector('Fraud Transfer', 'MEDIUM', [
            'user_id' => $expediteur_id,
            'amount' => $montant ?? 0,
            'fraud_score' => $fraud_score,
            'alerts' => $fraud_alerts
        ]);
    }

    // TOUT EST VALIDE - PROCÉDER AU VIREMENT (sauf si fraude critique)
    if (empty($nom_benificiaire_error) && empty($prenom_benificiaire_error) && 
        empty($RIB_error) && empty($montant_error) && isset($montant) && isset($id_Destinataire) &&
        !isset($_SESSION['fraud_blocked'])) {
        
        try {
            $pdo->beginTransaction();
            
            $stmt3 = $pdo->prepare('INSERT INTO transactions VALUES(null, ?, ?, ?, ?, NOW())');
            $stmt3->execute([$expediteur_id, $montant, $id_Destinataire, 'VIREMENT']);
            
            $transaction_id = $pdo->lastInsertId();
            
            $soustraire = 'UPDATE compte SET solde = solde - ? WHERE id_user = ?';
            $stm_soustraire = $pdo->prepare($soustraire);
            $stm_soustraire->execute([$montant, $expediteur_id]);
            
            $ajout = 'UPDATE compte SET solde = solde + ? WHERE id_user = ?';
            $stm_ajout = $pdo->prepare($ajout);
            $stm_ajout->execute([$montant, $id_Destinataire]);
            
            $pdo->commit();
            
            if (function_exists('log_transaction')) {
                log_transaction($expediteur_id, 'VIREMENT', $montant, [
                    'to_user_id' => $id_Destinataire,
                    'to_account_partial' => substr($RIB, -4),
                    'to_name' => $nom_benificiaire . ' ' . $prenom_benificiaire,
                    'transaction_id' => $transaction_id,
                    'reference' => 'Virement en ligne'
                ]);
            }
            
            // Collecte transaction réussie avec score fraude
            if ($fraud_score > 0) {
                collecte_transaction($montant, $nom_benificiaire . ' ' . $prenom_benificiaire, $fraud_level);
            } else {
                collecte_transaction($montant, $nom_benificiaire . ' ' . $prenom_benificiaire, 'Low');
            }
            
            $_SESSION['success'] = "Virement de " . number_format($montant, 2, ',', ' ') . 
                                  " € effectué avec succès vers " . 
                                  htmlspecialchars($nom_benificiaire . " " . $prenom_benificiaire);
            
            // Nettoyer fraud_blocked
            unset($_SESSION['fraud_blocked']);
            
            header('Location: Dashboard.php');
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            
            if (function_exists('log_security')) {
                log_security('TRANSFER_DB_ERROR', [
                    'user_id' => $expediteur_id,
                    'error' => $e->getMessage(),
                    'amount' => $montant ?? 0
                ]);
            }
            
            $montant_error = "Erreur technique lors du virement. Veuillez réessayer.";
        }
        
    } else {
        // COMPTER LES TENTATIVES ÉCHOUÉES
        $_SESSION['fraud_stats']['failed_attempts']++;
        
        if ($_SESSION['fraud_stats']['failed_attempts'] >= 3) {
            log_to_collector('Fraud Transfer', 'HIGH', [
                'user_id' => $expediteur_id,
                'failed_attempts' => $_SESSION['fraud_stats']['failed_attempts'],
                'reason' => 'MULTIPLE_FAILED_TRANSFERS'
            ]);
        }
        
        if (function_exists('log_security')) {
            log_security('TRANSFER_VALIDATION_FAILED', [
                'user_id' => $expediteur_id,
                'errors' => [
                    'nom' => !empty($nom_benificiaire_error),
                    'prenom' => !empty($prenom_benificiaire_error),
                    'rib' => !empty($RIB_error),
                    'montant' => !empty($montant_error),
                    'fraud_score' => $fraud_score
                ]
            ]);
        }

        $_SESSION['form_errors'] = [
            'nom' => $nom_benificiaire_error,
            'prenom' => $prenom_benificiaire_error,
            'rib' => $RIB_error,
            'montant' => $montant_error
        ];
        
        $_SESSION['form_data'] = [
            'nom_benificiaire' => htmlspecialchars($nom_benificiaire),
            'prenom_benificiaire' => htmlspecialchars($prenom_benificiaire),
            'RIB' => $RIB,
            'montant' => $montant_input
        ];
        
        // Nettoyer fraud_blocked si présent
        unset($_SESSION['fraud_blocked']);
        
        header('Location: virement.php');
        exit();
    }
}
?>