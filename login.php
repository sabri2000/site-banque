<?php 
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';
include 'login_process.php';
include 'includes/header.php';

// Collecter UNIQUEMENT si pas en POST (éviter double collecte)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    collecte_page_view('login');
}
?>
<!-- reste du HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Banque Unity'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
       
    /* Correction pour le layout global */
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
    }
    
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        background-color: #f5f7fa;
    }
    
    main {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    
    /* Styles spécifiques pour le formulaire de connexion */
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
    }
    
    .login-title {
        color: #2c3e50;
        margin-bottom: 25px;
        font-size: 24px;
        font-weight: 600;
        text-align: center;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 6px;
        color: #2c3e50;
        font-weight: 600;
        font-size: 14px;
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
    }
    
    .form-control:focus {
        outline: none;
        border-color: #3498db;
        box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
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
    
    .login-links {
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #eaeff2;
        font-size: 14px;
        color: #5a6c7d;
        text-align: center;
    }
    
    .login-links a {
        color: #3498db;
        text-decoration: none;
        font-weight: 500;
    }
    
    .login-links a:hover {
        text-decoration: underline;
    }
</style>
    </style>
</head>
<body>
    
    <main>
        <section class="login-section">
            <div class="login-container">
                <h2 class="login-title">Connexion</h2>
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="email">EMAIL</label>
                        <input type="text" id="email" name="email" class="form-control">
                        <span style="color:red"><?php echo $email_error ?? ""; ?></span>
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


                    <button type="submit" class="btn">SE CONNECTER</button>
                </form>
                <div class="login-links">
                    <p>Pas encore de compte? <a href="sign_in.php">Inscrivez-vous</a></p>
                </div>
            </div>
        </section>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>