<?php 
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';
require_once __DIR__ . '/includes/attack_detection.php';  // ← AJOUTER CETTE LIGNE

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

// Collecte UNE SEULE FOIS
collecte_page_view('cards');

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

// Collecter la page normalement (à éviter car déjà fait)
// collecte_page_view(basename(__FILE__, '.php'));

// --- Données des transactions ---
$transactions = [
    ['description' => 'Paiement ATACADAO K', 'date' => '2026-02-14', 'montant' => -50],
    ['description' => 'Retrait', 'date' => '2026-02-05', 'montant' => -1300],
    ['description' => 'Paiement', 'date' => '2026-01-23', 'montant' => -14],
    ['description' => 'Paiement', 'date' => '2026-01-23', 'montant' => -14],
    ['description' => 'Retrait', 'date' => '2026-01-19', 'montant' => -100],
    ['description' => 'Paiement RIM 1235 Morlinna', 'date' => '2026-01-15', 'montant' => -8],
];

// Grouper les transactions par mois
$grouped = [];
foreach ($transactions as $t) {
    $mois = date('F Y', strtotime($t['date']));
    $grouped[$mois][] = $t;
}

// Informations de la carte
try {
    $stmt = $pdo->prepare("
        SELECT c.numero_carte, c.date_exp, c.titulaire, c.type_carte, c.id_carte
        FROM cartes as c
        INNER JOIN compte as co ON c.id_compte = co.id_compte
        WHERE co.id_user = ?
    ");
    $stmt->execute([$_SESSION['id']]);
    $cartes = $stmt->fetch();
    
    if (!$cartes) {
        $cartes = [
            'numero_carte' => '**** **** **** ****',
            'date_exp' => '**/**',
            'titulaire' => $_SESSION['prenom_proprietaire'] . ' ' . $_SESSION['nom_proprietaire'],
            'type_carte' => 'Visa'
        ];
    }
} catch (PDOException $e) {
    error_log("Erreur carte: " . $e->getMessage());
    $cartes = [
        'numero_carte' => '**** **** **** ****',
        'date_exp' => '**/**',
        'titulaire' => 'Client Banque Unity',
        'type_carte' => 'Visa'
    ];
}
?>
<!-- reste du HTML ... -->
<!-- reste du HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes cartes - Banque Unity</title>
    <style>
        /* Style global inspiré de l'image */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            
            color: #333;
        }
        .carte-container {
            display: flex;
            justify-content: center;
            margin: 30px 0;
        }
        .carte {
            width: 350px;
            height: 200px;
            background: linear-gradient(135deg, #0a3147, #1b4f72);
            border-radius: 15px;
            color: white;
            padding: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            font-family: 'Courier New', monospace;
            position: relative;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .carte-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .carte {
    width: 350px;
    height: 200px;
    background-image: url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=600');
    background-size: cover;
    background-position: center;
    border-radius: 15px;
    color: white;
    padding: 20px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    font-family: 'Courier New', monospace;
    position: relative;
    border: 1px solid rgba(255,255,255,0.1);
}

/* Ajoutez une superposition sombre pour améliorer la lisibilité du texte */
.carte::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.3);
    border-radius: 15px;
    z-index: 1;
}

.carte > * {
    position: relative;
    z-index: 2;
}
        .logo {
            font-size: 1.2em;
            font-weight: bold;
            letter-spacing: 1px;
        }
        /* Puce de carte stylisée (remplacez par une image si besoin) */
        .chip {
            width: 40px;
            height: 30px;
            background: #ffd966;
            border-radius: 5px;
            position: relative;
        }
        .chip:before {
            content: "";
            position: absolute;
            top: 5px;
            left: 5px;
            width: 30px;
            height: 20px;
            background: #b8860b;
            border-radius: 3px;
        }
        /* Si vous avez une image de puce, décommentez ceci :
        .chip {
            background: url('images/chip.png') no-repeat center;
            background-size: contain;
            width: 40px;
            height: 30px;
        }
        */
        .carte-numero {
            font-size: 1.4em;
            letter-spacing: 2px;
            margin: 25px 0 15px;
        }
        .carte-infos {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }
        .carte-nom, .carte-expire {
            font-size: 0.9em;
            text-transform: uppercase;
        }
        .carte-reseau {
            position: absolute;
            bottom: 20px;
            right: 20px;
            font-size: 1.2em;
            font-style: italic;
            opacity: 0.9;
        }
        .transactions {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .transactions h2 {
            background-color: #e9ecef;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 20px 0 15px;
            font-size: 1.3em;
            color: #0a3147;
            border-left: 5px solid #1b4f72;
        }
        .transaction-list {
            list-style: none;
            padding: 0;
        }
        .transaction-list li {
            display: flex;
            justify-content: space-between;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            transition: background 0.2s;
        }
        .transaction-list li:hover {
            background: #f1f3f5;
        }
        .transaction-list li:last-child {
            border-bottom: none;
        }
        .desc {
            flex: 2;
            font-weight: 500;
        }
        .date {
            flex: 1;
            color: #6c757d;
        }
        .montant {
            flex: 1;
            text-align: right;
            font-weight: bold;
        }
        .montant.negatif {
            color: #dc3545;
        }
        .montant.positif {
            color: #28a745;
        }
        /* Titre de la page */
        .page-title {
            text-align: center;
            color: #0a3147;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
   
    <!-- Carte bancaire -->
    <div class="carte-container">
        <div class="carte">
            <div class="carte-header">
                <span class="logo">Banque Unity</span>
                <div class="chip"></div> <!-- Puce stylisée -->
            </div>
            <div class="numero_carte"><?= ($cartes['numero_carte']) ?></div>
            <div class="carte-infos">
                <div class="titulaire"><?= ($cartes['titulaire']) ?></div>
                <div class="date_exp"><?= ($cartes['date_exp']) ?></div>
            </div>
            <div class="carte-footer">
                 <div class="type_carte"><?= ($cartes['type_carte']) ?></div>
            </div>
        </div>
    </div>

    <!-- Liste des transactions -->
    <div class="transactions">
        <h2 style="margin-top: 0;">Historique des opérations</h2>
        <?php foreach ($grouped as $mois => $liste): ?>
            <h2><?= htmlspecialchars($mois) ?></h2>
            <ul class="transaction-list">
                <?php foreach ($liste as $t): ?>
                    <li>
                        <span class="desc"><?= htmlspecialchars($t['description']) ?></span>
                        <span class="date"><?= date('d F', strtotime($t['date'])) ?></span>
                        <span class="montant <?= $t['montant'] < 0 ? 'negatif' : 'positif' ?>">
                            <?= number_format($t['montant'], 0, ',', ' ') ?> DH
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </div>

    <?php include 'includes/footer.php';?>
</body>
</html>