<?php
// Inclure les fichiers nécessaires
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';
require_once __DIR__ . '/includes/attack_detection.php';  // ← AJOUTER CETTE LIGNE
include 'includes/header.php';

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

// Collecter la page normalement (une seule fois)
collecte_page_view('homepage');

// ... reste du HTML ...
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banque Unity | Votre partenaire financier de confiance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Variables de couleurs bancaires professionnelles */
        :root {
            --primary-blue: #003366;
            --secondary-blue: #0055a5;
            --accent-gold: #d4af37;
            --light-blue: #e6f2ff;
            --dark-gray: #333333;
            --medium-gray: #666666;
            --light-gray: #f5f5f5;
            --white: #ffffff;
            --success-green: #28a745;
            --warning-orange: #ffc107;
        }
         
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
        }
        
        body {
            background-color: var(--light-gray);
            color: var(--dark-gray);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header */
        header {
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-top {
            background-color: var(--primary-blue);
            color: var(--white);
            padding: 10px 0;
            font-size: 14px;
        }
        
        .header-top-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-top-links a {
            color: var(--white);
            text-decoration: none;
            margin-left: 20px;
            transition: opacity 0.3s;
        }
        
        .header-top-links a:hover {
            opacity: 0.8;
        }
        
        .header-main {
            padding: 20px 0;
        }
        
        .header-main-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            background-color: var(--primary-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-text {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-blue);
        }
        
        .logo-subtext {
            font-size: 14px;
            color: var(--medium-gray);
            margin-top: 3px;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 30px;
        }
        
        nav a {
            color: var(--dark-gray);
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: color 0.3s;
            position: relative;
        }
        
        nav a:hover {
            color: var(--secondary-blue);
        }
        
        nav a.active {
            color: var(--secondary-blue);
        }
        
        nav a.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--accent-gold);
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .login-btn {
            background-color: var(--secondary-blue);
            color: var(--white);
            border: none;
            padding: 10px 25px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .login-btn:hover {
            background-color: var(--primary-blue);
        }
        
        .language-selector {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--medium-gray);
            cursor: pointer;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 51, 102, 0.9), rgba(0, 85, 165, 0.9)), url('https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 80px 0;
            text-align: center;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .hero h1 {
            font-size: 42px;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .hero p {
            font-size: 20px;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            font-size: 16px;
        }
        
        .btn-primary {
            background-color: var(--accent-gold);
            color: var(--primary-blue);
            border: none;
        }
        
        .btn-primary:hover {
            background-color: #c19b2e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-secondary {
            background-color: transparent;
            color: var(--white);
            border: 2px solid var(--white);
        }
        
        .btn-secondary:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Services Section */
        .services {
            padding: 80px 0;
            background-color: var(--white);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 36px;
            color: var(--primary-blue);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--accent-gold);
        }
        
        .section-title p {
            color: var(--medium-gray);
            max-width: 700px;
            margin: 0 auto;
            font-size: 18px;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }
        
        .service-card {
            background-color: var(--light-gray);
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid var(--secondary-blue);
        }
        
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .service-icon {
            width: 70px;
            height: 70px;
            background-color: var(--light-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: var(--secondary-blue);
            font-size: 28px;
        }
        
        .service-card h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            font-size: 22px;
        }
        
        .service-card p {
            color: var(--medium-gray);
            margin-bottom: 20px;
        }
        
        .service-link {
            color: var(--secondary-blue);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .service-link:hover {
            text-decoration: underline;
        }
        
        /* Accounts Section */
        .accounts {
            padding: 80px 0;
            background-color: var(--light-blue);
        }
        
        .accounts-content {
            display: flex;
            align-items: center;
            gap: 50px;
        }
        
        .accounts-image {
            flex: 1;
        }
        
        .accounts-image img {
            width: 100%;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .accounts-text {
            flex: 1;
        }
        
        .accounts-text h2 {
            font-size: 36px;
            color: var(--primary-blue);
            margin-bottom: 20px;
        }
        
        .accounts-text p {
            font-size: 18px;
            color: var(--medium-gray);
            margin-bottom: 30px;
        }
        
        .features-list {
            list-style: none;
            margin-bottom: 30px;
        }
        
        .features-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .features-list i {
            color: var(--success-green);
            margin-top: 3px;
        }
        
        /* Login Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: var(--white);
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: modalAppear 0.3s ease-out;
        }
        
        @keyframes modalAppear {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal-header {
            background-color: var(--primary-blue);
            color: var(--white);
            padding: 20px;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            font-size: 22px;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: var(--white);
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            border-color: var(--secondary-blue);
            outline: none;
        }
        
        .modal-footer {
            padding: 0 30px 30px;
            text-align: center;
        }
        
        .modal-footer p {
            margin-top: 15px;
            color: var(--medium-gray);
            font-size: 14px;
        }
        
        .modal-footer a {
            color: var(--secondary-blue);
            text-decoration: none;
        }
        
        .security-notice {
            background-color: var(--light-gray);
            border-left: 4px solid var(--accent-gold);
            padding: 15px;
            margin-top: 20px;
            font-size: 14px;
            color: var(--medium-gray);
        }
        
        /* Footer */
        footer {
            background-color: var(--primary-blue);
            color: var(--white);
            padding: 60px 0 30px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-column h4 {
            font-size: 20px;
            margin-bottom: 20px;
            color: var(--accent-gold);
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #cccccc;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: var(--white);
        }
        
        .contact-info {
            list-style: none;
        }
        
        .contact-info li {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .contact-info i {
            color: var(--accent-gold);
            margin-top: 3px;
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 30px;
            text-align: center;
            color: #cccccc;
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .accounts-content {
                flex-direction: column;
            }
            
            .hero h1 {
                font-size: 36px;
            }
        }
        
        @media (max-width: 768px) {
            .header-main-content {
                flex-direction: column;
                gap: 20px;
            }
            
            nav ul {
                gap: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
                text-align: center;
            }
            
            .header-top-content {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .header-top-links a {
                margin: 0 10px;
            }
        }
    </style>
</head>
<body>
    <section class="hero">
        <div class="container hero-content">
            <h1>Votre succès financier, notre priorité</h1>
            <p>Découvrez une banque moderne et innovante qui place vos besoins au cœur de ses services. Solutions bancaires sur mesure pour chaque étape de votre vie.</p>
            <div class="hero-buttons">
                <a href="sign_in.php" class="btn btn-primary">Ouvrir un compte</a>
                <a href="#" class="btn btn-secondary">Découvrir nos services</a>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services">
        <div class="container">
            <div class="section-title">
                <h2>Nos Services Bancaires</h2>
                <p>Une gamme complète de services financiers conçus pour répondre à tous vos besoins</p>
            </div>
            
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Comptes & Cartes</h3>
                    <p>Comptes courants, comptes d'épargne et cartes bancaires adaptés à votre profil.</p>
                    <a href="#" class="service-link">En savoir plus <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3>Crédits Immobiliers</h3>
                    <p>Réalisez votre projet immobilier avec nos solutions de financement compétitives.</p>
                    <a href="#" class="service-link">En savoir plus <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Investissements</h3>
                    <p>Faites fructifier votre épargne avec nos solutions d'investissement diversifiées.</p>
                    <a href="#" class="service-link">En savoir plus <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Assurances</h3>
                    <p>Protégez-vous, votre famille et vos biens avec nos solutions d'assurance adaptées.</p>
                    <a href="#" class="service-link">En savoir plus <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Accounts Section -->
    <section class="accounts">
        <div class="container accounts-content">
            <div class="accounts-image">
                <img src="https://images.unsplash.com/photo-1554224155-6726b3ff858f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" alt="Services bancaires en ligne">
            </div>
            <div class="accounts-text">
                <h2>Banque en ligne sécurisée</h2>
                <p>Accédez à vos comptes où que vous soyez, 24h/24 et 7j/7, avec notre plateforme bancaire en ligne entièrement sécurisée.</p>
                
                <ul class="features-list">
                    <li><i class="fas fa-check-circle"></i> Consultation de vos comptes et opérations</li>
                    <li><i class="fas fa-check-circle"></i> Virements et prélèvements nationaux et internationaux</li>
                    <li><i class="fas fa-check-circle"></i> Paiement de factures en ligne</li>
                    <li><i class="fas fa-check-circle"></i> Souscription à des produits financiers</li>
                    <li><i class="fas fa-check-circle"></i> Alertes et notifications personnalisées</li>
                </ul>
                
                <a href="#" class="btn btn-primary">Découvrir la banque en ligne</a>
            </div>
        </div>
    </section>
<?php /*
    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Accès Espace Client</h3>
                <button class="close-modal" id="closeLogin">&times;</button>
            </div>
            <div class="modal-body">
                <form id="loginForm">
                    <div class="form-group">
                        <label for="username">Identifiant client</label>
                        <input type="text" id="username" placeholder="Votre identifiant" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" placeholder="Votre mot de passe" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Se connecter</button>
                    </div>
                    
                    <div class="security-notice">
                        <i class="fas fa-lock"></i> Votre connexion est sécurisée. Banque Unity utilise les dernières technologies de cryptage pour protéger vos données.
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <p>Première connexion ? <a href="#">Activez votre accès en ligne</a></p>
                <p>Identifiant ou mot de passe oublié ? <a href="#">Réinitialisez-les ici</a></p>
            </div>
        </div>
    </div>*/?>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h4>Banque Unity</h4>
                    <ul class="footer-links">
                        <li><a href="#">À propos de nous</a></li>
                        <li><a href="#">Nos engagements</a></li>
                        <li><a href="#">Carrières</a></li>
                        <li><a href="#">Relations investisseurs</a></li>
                        <li><a href="#">Presse</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Services Client</h4>
                    <ul class="footer-links">
                        <li><a href="#">Contactez-nous</a></li>
                        <li><a href="#">Agences & Distributeurs</a></li>
                        <li><a href="#">Tarifs et conditions</a></li>
                        <li><a href="#">Réclamations</a></li>
                        <li><a href="#">Accessibilité</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Sécurité & Confidentialité</h4>
                    <ul class="footer-links">
                        <li><a href="#">Sécurité en ligne</a></li>
                        <li><a href="#">Protection des données</a></li>
                        <li><a href="#">Mentions légales</a></li>
                        <li><a href="#">Politique des cookies</a></li>
                        <li><a href="#">Informations réglementaires</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Contact</h4>
                    <ul class="contact-info">
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <div>Tour Unity, Angle Boulevard Mohammed V et Rue Mohammed Diouri, Casablanca, Maroc</div>
                        </li>
                        <li>
                            <i class="fas fa-phone-alt"></i>
                            <div>05 20 21 22 23 (Service Client)</div>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <div>contact@banque-unity.ma</div>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            <div>Lun-Ven: 8h30-18h30 | Sam: 9h-13h</div>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2023 Banque Unity. Tous droits réservés. Banque agréée par Bank Al-Maghrib sous le n° 12345.</p>
                <p style="margin-top: 10px;">Ce site est protégé par <strong>Cybershield Security System</strong></p>
            </div>
        </div>
    </footer>

    <script>
        // Gestion de la modal de connexion
        document.addEventListener('DOMContentLoaded', function() {
            const openLoginBtn = document.getElementById('openLogin');
            const closeLoginBtn = document.getElementById('closeLogin');
            const loginModal = document.getElementById('loginModal');
            const loginForm = document.getElementById('loginForm');
            
            // Ouvrir la modal
            openLoginBtn.addEventListener('click', function(e) {
                e.preventDefault();
                loginModal.style.display = 'flex';
            });
            
            // Fermer la modal
            closeLoginBtn.addEventListener('click', function() {
                loginModal.style.display = 'none';
            });
            
            // Fermer la modal en cliquant en dehors
            window.addEventListener('click', function(e) {
                if (e.target === loginModal) {
                    loginModal.style.display = 'none';
                }
            });
            
            // Gestion de la soumission du formulaire
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const username = document.getElementById('username').value;
                const password = document.getElementById('password').value;
                
                // Simulation de connexion
                if (username && password) {
                    alert('Connexion en cours... (ceci est une démonstration)');
                    loginModal.style.display = 'none';
                    // En production, ici on enverrait la requête au serveur
                } else {
                    alert('Veuillez remplir tous les champs');
                }
            });
            
            // Simulation d'une alerte de sécurité (pour démo avec Cybershield)
            setTimeout(() => {
                console.log('%c[Cybershield Security Monitor]', 'color: #40e0d0; font-weight: bold;');
                console.log('%cBanque Unity - Site sécurisé - Toutes les protections sont actives', 'color: #28a745;');
                console.log('%cDétection: Utilisateur navigue sur le site bancaire - Session protégée', 'color: #40e0d0;');
                
                // Simulation d'une notification visuelle discrète
                const securityBadge = document.createElement('div');
                securityBadge.innerHTML = '<span style="background:#28a745;color:white;padding:5px 10px;border-radius:3px;font-size:12px;position:fixed;bottom:20px;right:20px;z-index:9999;"><i class="fas fa-shield-alt"></i> Protégé par Cybershield</span>';
                document.body.appendChild(securityBadge);
                
                // Supprimer après 5 secondes
                setTimeout(() => {
                    securityBadge.style.opacity = '0';
                    securityBadge.style.transition = 'opacity 1s';
                    setTimeout(() => securityBadge.remove(), 1000);
                }, 5000);
            }, 2000);
        });
    </script>
</body>
</html>