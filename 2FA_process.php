<?php
// ===== INCLUSION OBLIGATOIRE =====
require_once __DIR__ . '/includes/attack_detection.php';  // ← À AJOUTER

require_once __DIR__ . '/includes/collect.php';
require_once "includes/config.php";

// Détection SQL Injection
if (detect_sql_injection()) {
    log_to_collector('SQL Injection', 'CRITICAL', ['payload' => json_encode($_REQUEST)]);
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

// ... reste du code inchangé ...


// Vérifier si le code et l'utilisateur temporaire existent
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['user_temp'])) {
    log_security('2FA_SESSION_INVALID', [
        'session_id' => session_id(),
        'has_code' => isset($_SESSION['verification_code']),
        'has_user_temp' => isset($_SESSION['user_temp'])
    ]);
    header("Location: login.php");
    exit();
}

$code_error = "";
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Vérifier si c'est une demande de renvoi de code
    if (isset($_POST['renvoyer'])) {
        // Générer un nouveau code
        $new_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['verification_code'] = $new_code;
        
        // Envoyer par email
        include "send_mailer.php";
        $to = $_SESSION['user_temp']['email'];
        $subject = "Nouveau code de vérification Banque Unity";
        $body = "
            <h2>Nouveau code de vérification</h2>
            <p>Bonjour " . htmlspecialchars($_SESSION['user_temp']['nom_proprietaire']) . ",</p>
            <p>Voici votre nouveau code de vérification :</p>
            <h1 style='color:#e91e63; font-size: 32px;'>$new_code</h1>
            <p>Ce code est valide pendant 10 minutes.</p>
            <hr>
            <p>Cordialement,<br>L'équipe Banque Unity</p>
        ";
        
        if (send_email($to, $subject, $body)) {
            $success = "Un nouveau code a été envoyé à votre email.";
        } else {
            $error = "Erreur lors de l'envoi du code. Veuillez réessayer.";
        }
    } 
    // Sinon, vérification du code saisi
    else {
        // Vérifier si 'code' existe dans POST
        if (empty($_POST["code"])) {
            $code_error = "Veuillez entrer le code de vérification";
            log_security('2FA_NO_CODE', [
                'user_temp_id' => $_SESSION['user_temp']['id'] ?? 'unknown',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } 
        // Vérifier que le code est bien 6 chiffres et correspond
        elseif (!ctype_digit($_POST["code"]) || !preg_match('/^[0-9]{6}$/', $_POST["code"]) || $_POST["code"] != $_SESSION['verification_code']) {
            $code_error = "Code incorrect. Veuillez réessayer.";
            log_security('2FA_FAILED', [
                'user_temp_id' => $_SESSION['user_temp']['id'],
                'attempted_code_partial' => substr($_POST["code"], 0, 2) . '***',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } 
        // Code correct
        else {
            // Récupérer les données utilisateur temporaires
            $user_data = $_SESSION['user_temp'];
            
            // Connecter l'utilisateur
            $_SESSION['id'] = $user_data['id'];
            $_SESSION['nom_proprietaire'] = $user_data['nom_proprietaire'];
            $_SESSION['prenom_proprietaire'] = $user_data['prenom_proprietaire'];
            $_SESSION['email'] = $user_data['email'];
            
            // Vérifier si l'utilisateur a déjà un compte bancaire
            $check_compte = $pdo->prepare("SELECT id_compte FROM compte WHERE id_user = ?");
            $check_compte->execute([$_SESSION['id']]);
            $compte_existant = $check_compte->fetch();
            
            // Si pas de compte, en créer un
            if (!$compte_existant) {
                $solde = 0; // Solde initial
                $RIB = '';
                $found = false;
                
                // Tentative de génération d'un RIB unique
                for ($i = 0; $i < 1000; $i++) {
                    $RIB = '3000100001' . 
                        sprintf('%011d', mt_rand(0, 99999999999)) . 
                        sprintf('%03d', mt_rand(0, 97));
                    
                    $check = $pdo->prepare("SELECT id_compte FROM compte WHERE RIB = ?");
                    $check->execute([$RIB]);
                    if (!$check->fetch()) {
                        $found = true;
                        break;
                    }
                }
                
                // Insérer le nouveau compte
                $sql_compte = $pdo->prepare("INSERT INTO compte (id_compte, id_user, RIB, solde) VALUES (NULL, ?, ?, ?)");
                // ✅ CORRECTION: Un seul tableau avec tous les paramètres
                if ($sql_compte->execute([$_SESSION['id'], $RIB, $solde])) {
                    $compte_id = $pdo->lastInsertId();
                    
                    // Vérifier si l'utilisateur a déjà une carte bancaire
                    $check_carte = $pdo->prepare("SELECT id_carte FROM cartes WHERE id_compte = ?");
                    $check_carte->execute([$compte_id]);
                    $carte_existant = $check_carte->fetch();
                    
                    // Si pas de carte, en créer une
                    if (!$carte_existant) {
                        $titulaire = trim($_SESSION['prenom_proprietaire'] . ' ' . $_SESSION['nom_proprietaire']);
                        $numero_carte = sprintf("%04d %04d %04d %04d",
                            rand(1000, 9999),
                            rand(1000, 9999),
                            rand(1000, 9999),
                            rand(1000, 9999)
                        );
                        $mois = str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT);
                        $annee = date('y') + 5;
                        $date_exp = $mois . '/' . $annee;
                        $type_carte = (rand(0, 1) ? 'Visa' : 'Mastercard');
                        
                        $sql_carte = $pdo->prepare("INSERT INTO cartes (id_carte, id_compte, numero_carte, date_exp, titulaire, type_carte) VALUES (NULL, ?, ?, ?, ?, ?)");
                        $sql_carte->execute([$compte_id, $numero_carte, $date_exp, $titulaire, $type_carte]);
                    }
                } else {
                    log_security('ACCOUNT_CREATION_FAILED', ['user_id' => $_SESSION['id']]);
                }
            } else {
                // L'utilisateur a déjà un compte, on récupère son id_compte
                $compte_id = $compte_existant['id_compte'];
                
                // Vérifier si l'utilisateur a déjà une carte bancaire
                $check_carte = $pdo->prepare("SELECT id_carte FROM cartes WHERE id_compte = ?");
                $check_carte->execute([$compte_id]);
                $carte_existant = $check_carte->fetch();
                
                // Si pas de carte, en créer une
                if (!$carte_existant) {
                    $titulaire = trim($_SESSION['prenom_proprietaire'] . ' ' . $_SESSION['nom_proprietaire']);
                    $numero_carte = sprintf("%04d %04d %04d %04d",
                        rand(1000, 9999),
                        rand(1000, 9999),
                        rand(1000, 9999),
                        rand(1000, 9999)
                    );
                    $mois = str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT);
                    $annee = date('y') + 5;
                    $date_exp = $mois . '/' . $annee;
                    $type_carte = (rand(0, 1) ? 'Visa' : 'Mastercard');
                    
                    $sql_carte = $pdo->prepare("INSERT INTO cartes (id_carte, id_compte, numero_carte, date_exp, titulaire, type_carte) VALUES (NULL, ?, ?, ?, ?, ?)");
                    $sql_carte->execute([$compte_id, $numero_carte, $date_exp, $titulaire, $type_carte]);
                }
            }
            
            // Nettoyer les données temporaires de session
            unset($_SESSION['verification_code']);
            unset($_SESSION['user_temp']);
            
            // Régénérer l'ID de session pour plus de sécurité
            session_regenerate_id(true);
            
            // Rediriger vers le tableau de bord
            header("Location: Dashboard.php");
            exit();
        }
    }
}
?>