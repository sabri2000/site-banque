<?php
// AJOUTER CETTE LIGNE AU TOUT DÉBUT
include 'virement_process.php';
include 'includes/header.php'; 
require_once __DIR__ . '/includes/attack_detection.php';

require_once __DIR__ . '/includes/collect.php';
require_once 'includes/config.php';

// VÉRIFICATION DE CONNEXION
if (!isset($_SESSION['id'])) {
    log_security('UNAUTHORIZED_TRANSFER_ATTEMPT', [
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'session_id' => session_id()
    ]);
    header('Location: login.php');
    exit();
}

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

// ... le reste de votre code virement_process.php ...
?>
<!-- reste du HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banque Unity - Virement</title>
    <style>
        /* RESET ET STRUCTURE GLOBALE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        html, body {
            height: 100%;
        }
        
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        /* CORRECTION POUR LE CENTRAGE VERTICAL */
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
        }
        
        /* STYLE DU FORMULAIRE D'INSCRIPTION */
        .register-section {
            width: 100%;
            max-width: 450px; /* Un peu plus large pour l'inscription */
        }
        
        .register-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            border: 1px solid #dde3e8;
        }
        
        .register-title {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 24px;
            font-weight: 600;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d9e0;
            border-radius: 4px;
            font-size: 14px;
            background-color: #fafbfc;
            color: #2c3e50;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
            background-color: white;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .register-links {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eaeff2;
            font-size: 14px;
            color: #5a6c7d;
            text-align: center;
        }
        
        .register-links a {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }
        
        .register-links a:hover {
            text-decoration: underline;
        }
        
        span[style*="color:red"] {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            font-weight: 500;
        }
        
        /* RESPONSIVE */
        @media (max-width: 480px) {
            .register-container {
                padding: 20px 15px;
            }
            
            .register-title {
                font-size: 20px;
            }
            
            .form-group {
                margin-bottom: 12px;
            }
        }
    </style>
</head>
<body>
    
    <main>
        <section class="register-section">
            <div class="register-container">
                <h2 class="register-title">Virement</h2>
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="nom_benificiaire">Nom du bénificiaire</label>
                        <input type="text" id="nom_benificiaire" name="nom_benificiaire" class="form-control" required>
                        <span style="color:red"><?php echo $nom_benificiaire_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="prenom_benificiaire">Prénom du bénificiaire</label>
                        <input type="text" id="prenom_benificiaire" name="prenom_benificiaire" class="form-control" required>
                        <span style="color:red"><?php echo $prenom_benificiaire_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="RIB">RIB</label>
                        <input type="text" id="RIB" name="RIB" class="form-control" required>
                        <span style="color:red"><?php echo $RIB_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="montant">Montant</label>
                        <input type="text" id="montant" name="montant" class="form-control" required>
                        <span style="color:red"><?php echo $montant_error ?? ""; ?></span>
                    </div>
                    <button type="submit" class="btn">Valider</button>
                </form>
                 <?php
                // NETTOYER les données de session APRÈS affichage
                unset($_SESSION['form_errors']);
                unset($_SESSION['form_data']);
                ?>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>