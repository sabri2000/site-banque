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
collecte_page_view('history');   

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

// Collecter la page normalement (supprimer le doublon)
// collecte_page_view(basename(__FILE__, '.php'));  ← SUPPRIMEZ OU COMMENTEZ

$id = $_SESSION['id'];

// Récupérer TOUTES les transactions sans limite
try {
    $stmt = $pdo->prepare("SELECT * FROM transactions 
                          WHERE id_Expediteur = ? OR id_Destinataire = ?
                          ORDER BY date_virement DESC");
    $stmt->execute([$id, $id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur historique: " . $e->getMessage());
    $transactions = [];
}
?>
<!-- reste du HTML -->

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique complet - Banque Unity</title>
    <style>
        /* Style pour l'historique complet */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: #f8fafc;
            color: #1e293b;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .header h1 {
            color: #0f172a;
            font-size: 28px;
        }
        
        .back-link {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .transactions-table {
            width: 100%;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .transactions-table thead {
            background: #f1f5f9;
        }
        
        .transactions-table th {
            padding: 16px;
            text-align: left;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        
        .transactions-table tbody tr {
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.2s;
        }
        
        .transactions-table tbody tr:hover {
            background: #f8fafc;
        }
        
        .transactions-table td {
            padding: 16px;
            color: #334155;
        }
        
        .transaction-date {
            font-family: 'SF Mono', monospace;
            font-size: 14px;
            color: #64748b;
        }
        
        .transaction-amount {
            font-weight: 600;
            font-family: 'SF Mono', monospace;
        }
        
        .transaction-amount.credit {
            color: #10b981;
        }
        
        .transaction-amount.debit {
            color: #ef4444;
        }
        
        .transaction-description {
            display: flex;
            flex-direction: column;
        }
        
        .transaction-type {
            font-weight: 500;
            margin-bottom: 4px;
        }
        
        .transaction-details {
            font-size: 12px;
            color: #64748b;
        }
        
        .status-completed {
            background: #d1fae5;
            color: #065f46;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .no-transactions {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .no-transactions-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .no-transactions h3 {
            color: #64748b;
            margin-bottom: 10px;
        }
        
        .no-transactions p {
            color: #94a3b8;
        }
        
        .summary {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .summary h2 {
            color: #0f172a;
            margin-bottom: 15px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .summary-item {
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }
        
        .summary-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
            gap: 10px;
        }
        
        .pagination button {
            padding: 10px 20px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            cursor: pointer;
            color: #64748b;
            transition: all 0.2s;
        }
        
        .pagination button:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        
        .pagination button.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        @media (max-width: 768px) {
            .transactions-table {
                display: block;
                overflow-x: auto;
            }
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Historique complet des transactions</h1>
            <a href="Dashboard.php" class="back-link">← Retour au tableau de bord</a>
        </div>
        
        <!-- Résumé des transactions -->
        <div class="summary">
            <h2>Résumé</h2>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-label">Total des transactions</div>
                    <div class="summary-value"><?php echo count($transactions); ?></div>
                </div>
                <?php 
                $totalCredits = 0;
                $totalDebits = 0;
                
                foreach ($transactions as $transaction) {
                    if ($transaction['id_Destinataire'] == $id) {
                        $totalCredits += $transaction['montant'];
                    } else {
                        $totalDebits += $transaction['montant'];
                    }
                }
                ?>
                <div class="summary-item">
                    <div class="summary-label">Total reçu</div>
                    <div class="summary-value" style="color: #10b981;">+ <?php echo number_format($totalCredits, 2, ',', ' '); ?> €</div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Total envoyé</div>
                    <div class="summary-value" style="color: #ef4444;">- <?php echo number_format($totalDebits, 2, ',', ' '); ?> €</div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Solde net</div>
                    <div class="summary-value" style="color: <?php echo ($totalCredits - $totalDebits) >= 0 ? '#10b981' : '#ef4444'; ?>">
                        <?php echo number_format($totalCredits - $totalDebits, 2, ',', ' '); ?> €
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tableau des transactions -->
        <?php if (!empty($transactions)): ?>
            <table class="transactions-table">
                <thead>
                    <tr>
                        <th>Date & Heure</th>
                        <th>Description</th>
                        <th>Montant</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): 
                        $isCredit = ($transaction['id_Destinataire'] == $id);
                        $classeMontant = $isCredit ? 'credit' : 'debit';
                        $signe = $isCredit ? '+' : '-';
                        $description = $isCredit ? 'Virement reçu' : 'Virement envoyé';
                    ?>
                        <tr>
                            <td class="transaction-date">
                                <?php echo date('d/m/Y H:i', strtotime($transaction['date_virement'])); ?>
                            </td>
                            <td class="transaction-description">
                                <div class="transaction-type"><?php echo $description; ?></div>
                                <div class="transaction-details">
                                    <?php echo htmlspecialchars($transaction['type']); ?>
                                </div>
                            </td>
                            <td class="transaction-amount <?php echo $classeMontant; ?>">
                                <?php echo $signe . number_format($transaction['montant'], 2, ',', ' '); ?> €
                            </td>
                            <td>
                                <span class="status-completed">● Comptabilisé</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-transactions">
                <div class="no-transactions-icon">💳</div>
                <h3>Aucune transaction trouvée</h3>
                <p>Votre historique de transactions est vide</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>