<?php 
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';

// Collecte de la page d'inscription
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    collecte_page_view('registration');
}

include 'sign_in_process.php';
include 'includes/header.php';
?>
<!-- reste du HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banque Unity - Inscription</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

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
                <h2 class="register-title">Inscription</h2>
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="nom_proprietaire">Nom</label>
                        <input type="text" id="nom_proprietaire" name="nom_proprietaire" class="form-control" required>
                        <span style="color:red"><?php echo $nom_proprietaire_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="prenom_proprietaire">Prénom</label>
                        <input type="text" id="prenom_proprietaire" name="prenom_proprietaire" class="form-control" required>
                        <span style="color:red"><?php echo $prenom_proprietaire_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="text" id="email" name="email" class="form-control" required>
                        <span style="color:red"><?php echo $email_error ?? ""; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="CIN">CIN</label>
                        <input type="text" id="CIN" name="CIN" class="form-control" required>
                        <span style="color:red"><?php echo $CIN_error ?? ""; ?></span>
                    </div>
                     <div class="form-group" style="position: relative; ">
                        <label for="password">MOT DE PASSE</label>
                        <input type="password" id="password" name="password" class="form-control">
                        <span style="color:red"><?php echo $password_error ?? ""; ?></span>
                         <button type="button" 
                                id="togglePassword"
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                         <i class="fa fa-eye"></i>
                        </button>
                    </div>

                    <script>
                    const toggleBtn = document.getElementById('togglePassword');
                    const passwordInput = document.getElementById('password');

                    toggleBtn.addEventListener('click', function() {
                        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                        passwordInput.setAttribute('type', type);
                        
                        // Changer l'icône
                        this.innerHTML = type === 'password' ? '<i class="fa fa-eye"></i>' : '<i class="fa fa-eye-slash"></i>';
                    });
                    </script>
                    <div class="form-group" style="position: relative;">
                        <label for="repassword">Confirmer le mot de passe</label>
                        <input type="password" id="repassword" name="repassword" class="form-control">
                        <span style="color:red"><?php echo $repassword_error ?? ""; ?></span>
                         <button type="button" 
                                id="togglePassword"
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                         <i class="fa fa-eye"></i>
                        </button>
                    </div>

                    <div class="form-group">
                        <label for="phone">Numéro de Téléphone</label>
                        <input type="text" id="phone" name="phone" class="form-control" required>
                        <span style="color:red"><?php echo $phone_error ?? ""; ?></span>
                    </div>
                    <button type="submit" class="btn">S'inscrire</button>
                </form>
                <div class="register-links">
                    <p>Déjà un compte? <a href="login.php">Connectez-vous</a></p>
                </div>
            </div>
        </section>
    </main>
    

    <?php include 'includes/footer.php'; 
    collecte(['attack_type' => 'New Account Registration', 'severity' => 'LOW'], 'registration');
?>
</body>
</html>