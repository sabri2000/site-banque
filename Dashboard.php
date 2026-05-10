<?php
session_start();
require_once 'includes/config.php';
require_once __DIR__ . '/includes/collect.php';
require_once __DIR__ . '/includes/attack_detection.php';  // ← AJOUTER CETTE LIGNE

// Collecte de la page
collecte_page_view('dashboard');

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

// Collecter la page normalement (éviter doublon)
// collecte_page_view(basename(__FILE__, '.php'));  ← SUPPRIMEZ CETTE LIGNE (déjà appelé)

if (!isset($_SESSION['id'])) {
    log_security('UNAUTHORIZED_DASHBOARD_ACCESS', [
        'session_id' => session_id(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'
    ]);
    header('Location: index.php');
    exit();
}

log_auth('ACCESS_DASHBOARD', $_SESSION['id'], true);

log_security('DASHBOARD_ACCESS', [
    'user_id' => $_SESSION['id'],
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
]);

$id = $_SESSION['id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$user){
    log_error('SQL', "utilisateurs non trouvé pour ID: $id", [
        'user_id' => $id,
        'query' => 'SELECT * FROM users WHERE id = ?'
    ]);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Banque Unity</title>
    <style>
        /* STRUCTURE GLOBALE - DESIGN PROFESSIONNEL */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        html, body {
            height: 100%;
            background: #f8fafc;
        }
        
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: #1e293b;
            font-weight: 400;
            line-height: 1.5;
        }
        
        /* MAIN CONTENT */
        main {
            flex: 1;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* HEADER SECTION */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .user-greeting h1 {
            color: #0f172a;
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        
        .user-greeting p {
            color: #64748b;
            font-size: 15px;
        }
        
        .account-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .account-number {
            background: #ffffff;
            padding: 12px 24px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-family: 'SF Mono', 'Roboto Mono', monospace;
            font-size: 14px;
            color: #475569;
        }
        
        /* BALANCE SECTION */
        .balance-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 40px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        
        .balance-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .balance-title {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            font-weight: 500;
        }
        
        .balance-amount {
            font-size: 48px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -1px;
            margin: 20px 0;
        }
        
        .balance-trend {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #10b981;
            font-weight: 500;
            font-size: 14px;
        }
        
        .balance-trend.negative {
            color: #ef4444;
        }
        
        /* QUICK ACTIONS - DESIGN MODERNE */
        .quick-actions-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 24px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        
        .action-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 24px;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .action-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.08);
        }
        
        .action-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            color: white;
            font-size: 20px;
        }
        
        .action-card h3 {
            color: #0f172a;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .action-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.4;
        }
        
        /* TRANSACTIONS SECTION */
        .transactions-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 32px;
            border: 1px solid #e2e8f0;
        }
        
        .transactions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .view-all {
            color: #3b82f6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }
        
        .view-all:hover {
            color: #1d4ed8;
        }
        
        /* TABLE STYLING */
        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .transactions-table thead {
            border-bottom: 2px solid #f1f5f9;
        }
        
        .transactions-table th {
            padding: 16px;
            text-align: left;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .transactions-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }
        
        .transactions-table tbody tr:hover {
            background: #f8fafc;
        }
        
        .transactions-table td {
            padding: 20px 16px;
            color: #334155;
            font-size: 15px;
        }
        
        .transaction-date {
            color: #64748b;
            font-family: 'SF Mono', 'Roboto Mono', monospace;
            font-size: 14px;
        }
        
        .transaction-description {
            font-weight: 500;
        }
        
        .transaction-amount {
            font-weight: 600;
            font-family: 'SF Mono', 'Roboto Mono', monospace;
        }
        
        .transaction-amount.credit {
            color: #10b981;
        }
        
        .transaction-amount.debit {
            color: #ef4444;
        }
        
        .transaction-status {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        /* NO DATA STATE */
        .no-transactions {
            text-align: center;
            padding: 60px 20px;
        }
        
        .no-transactions-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .no-transactions h3 {
            color: #64748b;
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .no-transactions p {
            color: #94a3b8;
            font-size: 14px;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .account-info {
                flex-direction: column;
                align-items: flex-start;
                width: 100%;
            }
            
            .account-number {
                width: 100%;
                text-align: center;
            }
            
            .balance-amount {
                font-size: 36px;
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .transactions-table {
                display: block;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .transactions-table th,
            .transactions-table td {
                white-space: nowrap;
                min-width: 120px;
            }
        }
        
        @media (max-width: 480px) {
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .balance-section,
            .transactions-section {
                padding: 24px 16px;
            }
        }
        
        /* ANIMATIONS */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .balance-section,
        .quick-actions-section,
        .transactions-section {
            animation: fadeIn 0.4s ease-out;
        }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
</head>
<body>
    
    
    <main>
        <div class="container">
            <!-- En-tête du dashboard -->
            <div class="dashboard-header">
                <div class="user-greeting">
                    <?php
                    
                        $id = $_SESSION['id'];
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$id]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC); 
                        ?>
                    <h1>Bonjour, <?php echo htmlspecialchars($user['prenom_proprietaire']); ?></h1>
                    <p>Votre tableau de bord personnel</p>
                </div>
               
            </div>
            
            <!-- Section Solde -->
            <div class="balance-section">
                <div class="balance-header">
                    <div class="balance-title">Solde disponible</div>
                    <div class="balance-trend">
                        <span>+2.5% ce mois</span>
                    </div>
                </div>
                <?php
                $stmt2 = $pdo->prepare("SELECT solde FROM compte WHERE id_user = ? LIMIT 1");
                $stmt2->execute([$id]);
                $compte = $stmt2->fetch(PDO::FETCH_ASSOC); 
                ?>
                <div class="balance-amount"><?php echo number_format($compte['solde'], 2, ',', ' '); ?> €</div>
                <div style="color: #64748b; font-size: 14px; margin-top: 8px;">
                    Actualisé en temps réel • Dernière mise à jour aujourd'hui
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="quick-actions-section">
                <h2 class="section-title">Services rapides</h2>
                <div class="quick-actions">
                    <div class="action-card">
                        <a href="virement.php" style="text-decoration: none;"> 
                        <div class="action-icon">→</div>
                        <h3>Virement</h3>
                        <p>Transférez des fonds vers un autre compte</p>
                        </a>
                    </div>
                    <div class="action-card">
                         <a href="carte.php" style="text-decoration: none;"> 
                        <div class="action-icon">💳</div>
                        <h3>Paiements par carte</h3>
                        <p>Paiements en utilisons la carte</p>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Dernières transactions -->
            <div class="transactions-section">
                <div class="transactions-header">
                    <h2 class="section-title">Activité récente</h2>
                    <a href="historique_trans.php" class="view-all">Voir tout l'historique →</a>
                </div>
                
                <?php 
    try {
        $stmt3 = $pdo->prepare("  SELECT * FROM transactions 
                                WHERE id_Expediteur = ? OR id_Destinataire = ?
                                ORDER BY date_virement DESC 
                                LIMIT 5");
        $stmt3->execute([$id, $id]);
        $transactions = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        log_error('SQL_TRANSACTIONS', $e->getMessage());
        $transactions = [];
    }
    
    if (!empty($transactions)): ?>
        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Montant</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): 
                    // Déterminer si c'est un crédit (argent reçu) ou un débit (argent envoyé)
                    $isCredit = ($transaction['id_Destinataire'] == $id);
                    $montant = $transaction['montant'];
                    $classeMontant = $isCredit ? 'credit' : 'debit';
                    $signe = $isCredit ? '+' : '-';
                ?>
                    <tr>
                        <td class="transaction-date"><?php echo date('d/m/Y H:i', strtotime($transaction['date_virement'])); ?></td>
                        <td class="transaction-description">
                            <?php 
                            if ($isCredit) {
                                echo "Virement reçu";
                            } else {
                                echo "Virement envoyé";
                            }
                            ?>
                        </td>
                        <td class="transaction-amount <?php echo $classeMontant; ?>">
                            <?php echo $signe . number_format($montant, 2, ',', ' '); ?> €
                        </td>
                        <td>
                            <span class="transaction-status status-completed">● Comptabilisé</span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-transactions">
                        <div class="no-transactions-icon">💳</div>
                        <h3>Aucune transaction récente</h3>
                        <p>Vos transactions futures apparaîtront ici</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Animation fluide pour le solde
        document.addEventListener('DOMContentLoaded', function() {
            const balanceElement = document.querySelector('.balance-amount');
            if (balanceElement) {
                const balanceText = balanceElement.textContent.trim();
                const targetAmount = parseFloat(balanceText.replace(/[^\d,]/g, '').replace(',', '.'));
                
                // Effet de comptage
                let currentAmount = 0;
                const duration = 1500; // 1.5 secondes
                const steps = 60;
                const increment = targetAmount / steps;
                const stepDuration = duration / steps;
                
                const formatCurrency = (amount) => {
                    return amount.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' €';
                };
                
                const updateBalance = () => {
                    currentAmount += increment;
                    if (currentAmount >= targetAmount) {
                        currentAmount = targetAmount;
                        balanceElement.textContent = formatCurrency(currentAmount);
                        return;
                    }
                    
                    balanceElement.textContent = formatCurrency(currentAmount);
                    setTimeout(updateBalance, stepDuration);
                };
                
                balanceElement.textContent = '0,00 €';
                setTimeout(updateBalance, 300); // Petit délai avant démarrage
            }
            
            // Effet hover amélioré pour les cartes d'action
            const actionCards = document.querySelectorAll('.action-card');
            actionCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Animation d'apparition progressive
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            // Observer les sections principales
            const sections = document.querySelectorAll('.balance-section, .quick-actions-section, .transactions-section');
            sections.forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(section);
            });
        });
    </script>
</body>
</html>