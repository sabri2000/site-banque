<?php

require_once __DIR__ . '/includes/collect.php';
if (isset($_SESSION['id'])) {
    header('Location: Dashboard.php');
    exit();
}

$nom_proprietaire_error = "";
$prenom_proprietaire_error = "";
$email_error = "";
$password_error = "";
$repassword_error = "";
$CIN_error = "";
$phone_error = "";

require_once "includes/config.php";   

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // VALIDATION NOM
    if (strlen(trim($_POST["nom_proprietaire"])) < 2 
        || !preg_match("/^[a-zA-ZÀ-ÿ0-9\s\-]+$/", $_POST["nom_proprietaire"]) 
        || empty($_POST["nom_proprietaire"])) {
        $nom_proprietaire_error = "Le format de votre nom n'est pas valide";
        log_security('SIGNUP_INVALID_NAME', [
            'nom' => substr($_POST["nom_proprietaire"], 0, 3) . '***',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }
    
    // VALIDATION PRÉNOM
    if (strlen(trim($_POST["prenom_proprietaire"])) < 2 
        || !preg_match("/^[a-zA-ZÀ-ÿ0-9\s\-]+$/", $_POST["prenom_proprietaire"]) 
        || empty($_POST["prenom_proprietaire"])) {
        $prenom_proprietaire_error = "Le format de votre prenom n'est pas valide";
        log_security('SIGNUP_INVALID_SURNAME', [
            'prenom' => substr($_POST["prenom_proprietaire"], 0, 3) . '***',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }

    // VALIDATION EMAIL
    if (empty(trim($_POST["email"]))) {
        $email_error = "L'email est obligatoire !";
        log_security('SIGNUP_EMPTY_EMAIL', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } elseif (!filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) {
        $email_error = "Format email invalide !";
        log_security('SIGNUP_INVALID_EMAIL', [
            'email' => $_POST['email'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } else {
        $count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $count->execute([':email' => $_POST["email"]]);
        if ($count->fetchColumn() > 0) {
            $email_error = "Cet email est déjà utilisé";
            log_security('SIGNUP_EMAIL_DUPLICATE', [
                'email' => $_POST['email'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        }
    }

    // VALIDATION CIN
    if (empty(trim($_POST["CIN"]))) {
        $CIN_error = "Le CIN est obligatoire !";
        log_security('SIGNUP_EMPTY_CIN', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } elseif (!preg_match('/^[a-zA-Z]{1,2}[0-9]{4,6}$/', $_POST["CIN"])) {
        $CIN_error = "Format CIN invalide (ex: AB12345)";
        log_security('SIGNUP_INVALID_CIN', [
            'CIN' => $_POST['CIN'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } else {
        $count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE CIN = :CIN");
        $count->execute([':CIN' => $_POST["CIN"]]);
        if ($count->fetchColumn() > 0) {
            $CIN_error = "Ce CIN est déjà utilisé";
            log_security('SIGNUP_CIN_DUPLICATE', [ // CORRIGÉ ICI
                'CIN' => $_POST['CIN'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        }
    }
    
    // VALIDATION MOT DE PASSE
    if (empty(trim($_POST["password"]))) {
        $password_error = "Le mot de passe est obligatoire !";
    } elseif (strlen($_POST["password"]) < 8 || !preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/", $_POST["password"])) {
        $password_error = "Le mot de passe doit contenir majuscules, minuscules, chiffres et caractères spéciaux !";
    }
    
    // CONFIRMATION MOT DE PASSE
    if (empty(trim($_POST["repassword"]))) {
        $repassword_error = "Veuillez confirmer le mot de passe !";
    } elseif ($_POST["password"] !== $_POST["repassword"]) {
        $repassword_error = "Les mots de passe ne correspondent pas !";
        log_security('SIGNUP_PASSWORD_MISMATCH', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }

    // VALIDATION TÉLÉPHONE
    if (strlen(trim($_POST["phone"])) !== 10  
        || empty($_POST["phone"])
        || !ctype_digit($_POST["phone"])) {
        $phone_error = "Ce numéro de téléphone n'est pas valide";
        log_security('SIGNUP_INVALID_PHONE', [
            'phone' => $_POST['phone'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }

    // TOUTES LES VALIDATIONS RÉUSSIES
    if (empty($nom_proprietaire_error) && empty($prenom_proprietaire_error) && empty($email_error) && 
        empty($password_error) && empty($repassword_error) && empty($CIN_error) && empty($phone_error)) { 

        $nom_proprietaire = htmlspecialchars($_POST['nom_proprietaire']);
        $prenom_proprietaire = htmlspecialchars($_POST['prenom_proprietaire']);
        $email = htmlspecialchars($_POST['email']);
        $CIN = htmlspecialchars($_POST['CIN']);
        $password = password_hash($_POST["password"], PASSWORD_DEFAULT);  
        $phone = htmlspecialchars($_POST['phone']);

        // LOG TENTATIVE
        log_security('SIGNUP_ATTEMPT', [
            'email_partial' => substr($email, 0, 3) . '***',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        $sqlstate = $pdo->prepare("INSERT INTO users VALUES(null,?,?,?,?,?,?)");
        
           $check_compte = $pdo->prepare("SELECT COUNT(*) FROM compte WHERE id_user = ?");
            $check_compte->execute([$_SESSION['id']]);
            $has_compte = $check_compte->fetchColumn();
            
            // Si pas de compte, en créer un
            if (!$has_compte) {
                $solde = 0; // Solde initial
                
                for ($i = 0; $i < 1000; $i++) {
                    // Générer RIB de 24 chiffres
                    $RIB = '3000100001' . 
                        sprintf('%011d', mt_rand(0, 99999999999)) . 
                        sprintf('%03d', mt_rand(0, 97));
                    
                    // Vérifier si le RIB existe déjà
                    $check = $pdo->prepare("SELECT RIB FROM compte WHERE RIB = ?");
                    $check->execute([$RIB]);
                    
            // Si le RIB existe déjà, continuer pour en générer un nouveau
            if ($check->fetch()) {
                continue ;
            }
            $id_user=$_SESSION['id'];
            // RIB unique, on l'insère
            $sqlstate_2 = $pdo->prepare("INSERT INTO compte (id_compte,id_user,RIB,solde) VALUES(null,?,?,?)");
            $sqlstate_2->execute([$id_user, $RIB, $solde]); 

            break;
        }
    }

           

        if ($sqlstate->execute([$nom_proprietaire, $prenom_proprietaire, $email, $CIN, $password, $phone])) {
            $id = $pdo->lastInsertId();
            
            // LOGS SUCCÈS
            log_auth('SIGNUP', $id, true, 'User registered successfully');
            log_security('NEW_USER_REGISTERED', [
                'user_id' => $id,
                'email_partial' => substr($email, 0, 3) . '***',
                'cin_partial' => substr($CIN, 0, 2) . '***',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            
            header('location:login.php');
            exit();
        } else {
            // ÉCHEC INSERTION SQL
            log_auth('SIGNUP', 0, false, 'Database insertion failed');
            log_security('SIGNUP_DB_FAILED', [
                'email_partial' => substr($email, 0, 3) . '***',
                'error' => 'SQL execution error',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            $email_error = "Erreur lors de l'inscription. Veuillez réessayer.";
        }
        
    } else {
        // LOG VALIDATION ÉCHOUÉE
        $errors_detailed = [];
        if (!empty($nom_proprietaire_error)) $errors_detailed[] = 'nom';
        if (!empty($prenom_proprietaire_error)) $errors_detailed[] = 'prenom';
        if (!empty($email_error)) $errors_detailed[] = 'email';
        if (!empty($password_error)) $errors_detailed[] = 'password';
        if (!empty($CIN_error)) $errors_detailed[] = 'CIN';
        if (!empty($phone_error)) $errors_detailed[] = 'phone';
        
        log_auth('SIGNUP', 0, false, 'Form validation failed: ' . implode(', ', $errors_detailed));
        log_security('SIGNUP_VALIDATION_FAILED', [
            'email' => $_POST['email'] ?? 'not_provided',
            'errors' => $errors_detailed,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }
} 
?>