<?php 
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';

// Collecte de la page 2FA
collecte_page_view('2fa');

include '2FA_process.php';
include 'includes/header.php';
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
?>
<!-- reste du HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA - Banque Unity</title>
    <style>
        /* STRUCTURE GLOBALE */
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
        
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
        }
        
        /* STYLE 2FA */
        .login-section {
            width: 100%;
            max-width: 400px;
        }
        
        .login-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            border: 1px solid #dde3e8;
            text-align: center;
        }
        
        .login-title {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 24px;
            font-weight: 600;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d9e0;
            border-radius: 4px;
            font-size: 16px;
            background-color: #fafbfc;
            color: #2c3e50;
            text-align: center;
            letter-spacing: 2px;
            font-weight: 600;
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
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .login-links {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .login-links button {
            background: none;
            border: none;
            color: #3498db;
            font-size: 14px;
            cursor: pointer;
            padding: 5px 0;
            text-decoration: underline;
            text-underline-offset: 3px;
            transition: color 0.2s;
        }
        
        .login-links button:hover {
            color: #2980b9;
        }
        
        .info-text {
            color: #5a6c7d;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        span[style*="color:red"] {
            display: block;
            margin-top: 8px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .security-notice {
            background-color: #f8f9fa;
            border: 1px solid #e1e8ed;
            padding: 12px 15px;
            margin: 20px 0;
            border-radius: 4px;
            font-size: 13px;
            color: #5a6c7d;
            line-height: 1.5;
        }
        
        .security-notice::before {
            content: "🔒 ";
            margin-right: 5px;
        }
        
        /* RESPONSIVE */
        @media (max-width: 480px) {
            .login-container {
                padding: 25px 20px;
            }
            
            .login-title {
                font-size: 22px;
            }
            
            .login-links {
                flex-direction: column;
                gap: 10px;
            }
            
            .login-links button {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <main>
        <section class="login-section">
            <div class="login-container">
                <h2 class="login-title">Vérification en 2 Étapes</h2>
                
                <div class="security-notice">
                    Un code de vérification a été envoyé à votre email. Veuillez le saisir ci-dessous.
                </div>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="code">Code de vérification</label>
                        <input type="text" id="code" name="code" class="form-control" 
                               maxlength="6" >
                        <span style="color:red"><?php echo $code_error ?? ""; ?></span>
                    </div>
                    
                    <button type="submit" class="btn">Vérifier le code</button>
                    
                    <div class="login-links">
                        <button type="submit" name="renvoyer" class="btn-link">Renvoyer le code</button>
                        <button type="submit" name="autre_methode" class="btn-link">Autre méthode</button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <?php 
    include 'includes/footer.php'; 
  
    ?>
</body>
</html>