<?php
// ===== INCLUSIONS OBLIGATOIRES =====
require_once __DIR__ . '/includes/attack_detection.php';  // ← AJOUTÉ (fichier des fonctions de détection)
require_once __DIR__ . '/includes/collect.php';
include "send_mailer.php";
require_once "includes/config.php";

// ===== DÉTECTIONS AU DÉBUT =====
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

// Initialisation des variables
$email_error = "";
$password_error = "";
$ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

// Configuration du rate limiting
$max_attempts = 5;
$time_wait = 30 * 60;      // 30 minutes
$time_5_attempts = 5 * 60; // 5 minutes

// Récupération des données de session
$nbr_attempts = $_SESSION['nbr_attempts'] ?? 0;
$time_to_retry = $_SESSION['time_to_retry'] ?? 0;
$status = $_SESSION['status'] ?? "";
$time_1st_attempts = $_SESSION['time_1st_attempts'] ?? time();

// VÉRIFICATION DU BLOCAGE (DOIT ÊTRE AVANT TOUT)
if ($status == "blocked") {
    if ($time_to_retry > time()) {
        $time_left = $time_to_retry - time();
        echo "il vous reste $time_left secondes pour réessayer le login";
        echo "Vous êtes bloqué...";
        
        if (function_exists('log_security')) {
            log_security('LOGIN_RATE_LIMITED', [
                'blocked_until' => $time_to_retry,
                'remaining_time' => $time_left
            ]);
        }
        
        exit();
    } else {
        // Déblocage automatique
        if (function_exists('log_security')) {
            log_security('RATE_LIMIT_AUTO_UNBLOCKED', [
                'blocked_until_was' => $time_to_retry
            ]);
        }
        
        $nbr_attempts = 0;
        $_SESSION['nbr_attempts'] = 0;
        unset($_SESSION['status']);
        unset($_SESSION['time_to_retry']);
        $time_1st_attempts = time();
        $_SESSION['time_1st_attempts'] = $time_1st_attempts;
    }
}

// Réinitialisation si plus de 5 minutes depuis la première tentative
if ($nbr_attempts > 0 && (time() - $time_1st_attempts) > $time_5_attempts) {
    if (function_exists('log_security')) {
        log_security('RATE_LIMIT_WINDOW_RESET', [
            'attempts_reset_from' => $nbr_attempts,
            'time_since_first_attempt' => time() - $time_1st_attempts
        ]);
    }
    
    $nbr_attempts = 0;
    $_SESSION['nbr_attempts'] = 0;
    $time_1st_attempts = time();
    $_SESSION['time_1st_attempts'] = $time_1st_attempts;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validation des champs
    if (empty(trim($_POST["email"]))) {
        $email_error = "L'email est obligatoire !";
        if (function_exists('log_security')) {
            log_security('LOGIN_ATTEMPT_EMPTY_EMAIL');
        }
    } elseif (!filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) {
        $email_error = "Format email invalide !";
        if (function_exists('log_security')) {
            log_security('LOGIN_ATTEMPT_INVALID_EMAIL_FORMAT', [
                'email' => $_POST["email"]
            ]);
        }
    }
    
    if (empty(trim($_POST["password"]))) {
        $password_error = "Le mot de passe est obligatoire !";
    } elseif (strlen($_POST["password"]) < 8) {
        $password_error = "Le mot de passe doit contenir au moins 8 caractères !";
    }
    
    // Si validation réussie
    if (empty($email_error) && empty($password_error)) {
        
        // Vérification de l'existence de l'utilisateur
        $count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $count->execute([':email' => $_POST["email"]]);
        $user_count = $count->fetchColumn();
        
        if ($user_count == 0) {
            $error_message = "Cet email ne correspond à aucun utilisateur";
            
            if (function_exists('log_security')) {
                log_security('LOGIN_FAILED_USER_NOT_FOUND', [
                    'email' => $_POST["email"],
                    'attempts' => $nbr_attempts + 1
                ]);
            }
            
            // Détection brute force
            $nbr_attempts++;
            $_SESSION['nbr_attempts'] = $nbr_attempts;
            
            // Vérifier si c'est une attaque brute force
            if ($nbr_attempts >= 3) {
                $attack_type = 'Brute Force';
                $severity = 'HIGH';
                if (function_exists('log_to_collector')) {
                    log_to_collector($attack_type, $severity, [
                        'failed_logins' => $nbr_attempts,
                        'username' => $_POST['email']
                    ]);
                }
            }
            
            collecte_login(false, $_POST['email']);
            
            if ($nbr_attempts == 1) {
                $time_1st_attempts = time();
                $_SESSION['time_1st_attempts'] = $time_1st_attempts;
            }
            
            $attempts_left = $max_attempts - $nbr_attempts;
            if ($attempts_left > 0) {
                $error_message .= " (Essais restants : $attempts_left)";
            }
            $email_error = $error_message;
            
        } else {
            // Récupération de l'utilisateur
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute([':email' => $_POST["email"]]);
            $user = $stmt->fetch();
            
            // Vérification du mot de passe
            if (!$user || !password_verify($_POST["password"], $user["password"])) {
                $email_error = "Email ou mot de passe incorrect";
                $password_error = "Email ou mot de passe incorrect";
                
                if (function_exists('log_security')) {
                    log_security('LOGIN_FAILED_INVALID_PASSWORD', [
                        'email' => $_POST["email"],
                        'attempts' => $nbr_attempts + 1
                    ]);
                }
                
                // Détection brute force
                $nbr_attempts++;
                $_SESSION['nbr_attempts'] = $nbr_attempts;
                
                // Vérifier si c'est une attaque brute force
                if ($nbr_attempts >= 3) {
                    $attack_type = 'Brute Force';
                    $severity = 'HIGH';
                    if (function_exists('log_to_collector')) {
                        log_to_collector($attack_type, $severity, [
                            'failed_logins' => $nbr_attempts,
                            'username' => $_POST['email']
                        ]);
                    }
                }
                
                collecte_login(false, $_POST['email']);
                
                if ($nbr_attempts == 1) {
                    $time_1st_attempts = time();
                    $_SESSION['time_1st_attempts'] = $time_1st_attempts;
                }
                
                $attempts_left = $max_attempts - $nbr_attempts;
                if ($attempts_left > 0) {
                    $password_error .= " (Essais restants : $attempts_left)";
                }
                
                // VÉRIFICATION DU BLOCAGE
                if ($nbr_attempts >= $max_attempts) {
                    $time_last_attempts = time();
                    $time_gap = $time_last_attempts - $time_1st_attempts;
                    
                    if ($time_gap <= $time_5_attempts) {
                        $status = "blocked";
                        $time_to_retry = time() + $time_wait;
                        
                        $_SESSION['status'] = $status;
                        $_SESSION['time_to_retry'] = $time_to_retry;
                        $_SESSION['time_1st_attempts'] = $time_1st_attempts;
                        $_SESSION['nbr_attempts'] = $nbr_attempts;
                        
                        if (function_exists('log_security')) {
                            log_security('ACCOUNT_BLOCKED_RATE_LIMIT', [
                                'email' => $_POST["email"],
                                'attempts' => $nbr_attempts,
                                'time_gap' => $time_gap,
                                'blocked_until' => $time_to_retry
                            ]);
                        }
                        
                        echo "Vous avez dépassé le nombre maximum de tentatives. Compte bloqué pour 30 minutes.";
                    } else {
                        // Réinitialisation si la fenêtre de 5 minutes est dépassée
                        $nbr_attempts = 1;
                        $_SESSION['nbr_attempts'] = 1;
                        $time_1st_attempts = time();
                        $_SESSION['time_1st_attempts'] = $time_1st_attempts;
                        
                        if (function_exists('log_security')) {
                            log_security('RATE_LIMIT_WINDOW_EXPIRED_RESET', [
                                'email' => $_POST["email"],
                                'old_attempts' => $max_attempts,
                                'new_attempts' => 1
                            ]);
                        }
                    }
                }
                
            } else {
                // AUTHENTIFICATION RÉUSSIE
                
                if (function_exists('log_security')) {
                    log_security('LOGIN_ATTEMPT_SUCCESSFUL', [
                        'email' => $_POST["email"],
                        '2fa_required' => true
                    ]);
                }
                
                // Réinitialiser compteur brute force
                $_SESSION['nbr_attempts'] = 0;
                collecte_login(true, $_POST['email']);
                
                // RÉINITIALISER LES COMPTEURS (réussite)
                unset($_SESSION['nbr_attempts']);
                unset($_SESSION['time_1st_attempts']);
                unset($_SESSION['status']);
                unset($_SESSION['time_to_retry']);
                
                // Génération du code 2FA
                $verification_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                
                // Stockage en session
                $_SESSION['verification_code'] = $verification_code;
                $_SESSION['user_temp'] = $user;
                $_SESSION['verification_code_time'] = time();
                
                // Préparation de l'email
                $to = $user['email'];
                $subject = "Votre code de vérification CyberShield AI";
                $body = "
                    <h2>Vérification en deux étapes</h2>
                    <p>Bonjour " . htmlspecialchars($user['nom_proprietaire']) . ",</p>
                    <p>Votre code de vérification pour vous connecter à Banque Unity est :</p>
                    <h1 style='color: #1ed1e9; font-size: 32px;'>$verification_code</h1>
                    <p>Ce code est valide pendant 10 minutes.</p>
                    <p>Si vous n'avez pas demandé cette connexion, veuillez ignorer cet email.</p>
                    <hr>
                    <p>Cordialement,<br>L'équipe Banque Unity</p>
                ";
                
                // Envoi de l'email
                if (send_email($to, $subject, $body)) {
                    if (function_exists('log_security')) {
                        log_security('2FA_CODE_SENT', [
                            'email_sent_to' => $to
                        ]);
                    }
                    
                    header("Location: 2FA.php");
                    exit();
                } else {
                    if (function_exists('log_error')) {
                        log_error('EMAIL_SEND_FAILED', "Failed to send 2FA code");
                    }
                    $email_error = "Erreur d'envoi du code. Veuillez réessayer.";
                    
                    if (function_exists('log_security')) {
                        log_security('2FA_EMAIL_SEND_FAILED', [
                            'error' => 'Email delivery failed'
                        ]);
                    }
                }
            }
        }
    } else {
        if (function_exists('log_security')) {
            log_security('LOGIN_VALIDATION_FAILED', [
                'email_error' => !empty($email_error),
                'password_error' => !empty($password_error),
                'email' => $_POST["email"] ?? 'not_provided'
            ]);
        }
    }
}
?>