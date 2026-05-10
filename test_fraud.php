<?php
/**
 * test_fraud.php - Script de test pour la détection de fraude
 * À placer dans le dossier racine de Banque-Unity
 * 
 * UTILISATION: http://localhost/Banque-Unity/test_fraud.php
 */

session_start();

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id'])) {
    echo "<h2 style='color:red'>❌ Vous devez d'abord vous connecter</h2>";
    echo "<a href='login.php'>Se connecter</a>";
    exit();
}

// Forcer la réinitialisation des stats de fraude pour les tests
if (isset($_GET['reset'])) {
    $_SESSION['fraud_stats'] = [
        'transfer_count' => 0,
        'last_transfer_time' => 0,
        'recipients' => [],
        'failed_attempts' => 0,
        'total_amount_today' => 0
    ];
    echo "<div style='background:#28a745;color:white;padding:10px;margin:10px 0;border-radius:5px;'>✅ Statistiques de fraude réinitialisées</div>";
}

$user_id = $_SESSION['id'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Détection de Fraude - CyberShield</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0a0e17;
            color: #e0e0e0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 { color: #40e0d0; border-bottom: 2px solid #40e0d0; padding-bottom: 10px; }
        h2 { color: #40e0d0; margin-top: 30px; }
        .test-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .test-card {
            background: #1a1f2e;
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .test-card:hover { transform: translateY(-5px); }
        .test-card.critical { border-left-color: #dc3545; }
        .test-card.high { border-left-color: #fd7e14; }
        .test-card.medium { border-left-color: #ffc107; }
        .test-card.low { border-left-color: #28a745; }
        .test-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
        .test-desc { color: #aaa; font-size: 13px; margin-bottom: 15px; }
        .test-button {
            background: #40e0d0;
            color: #0a0e17;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }
        .test-button:hover { background: #20b2aa; transform: scale(1.02); }
        pre {
            background: #0a0e17;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 12px;
            margin-top: 15px;
        }
        .status-ok { color: #28a745; }
        .status-warning { color: #ffc107; }
        .status-danger { color: #dc3545; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        th { background: #1a1f2e; color: #40e0d0; }
        .btn-reset {
            background: #fd7e14;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .btn-reset:hover { background: #e66a00; }
    </style>
</head>
<body>
<div class="container">
    <h1>🛡️ CyberShield - Test de Détection de Fraude</h1>
    <p>Utilisateur connecté: <strong><?php echo htmlspecialchars($_SESSION['nom_proprietaire'] ?? $_SESSION['username'] ?? 'User'); ?></strong></p>
    
    <form method="GET" style="display: inline;">
        <button type="submit" name="reset" value="1" class="btn-reset">🔄 Réinitialiser les stats de fraude</button>
    </form>
    
    <h2>📊 État Actuel des Statistiques de Session</h2>
    <table>
        <tr><th>Métrique</th><th>Valeur</th><th>Statut</th></tr>
        <tr>
            <td>Nombre de virements</td>
            <td><?php echo $_SESSION['fraud_stats']['transfer_count'] ?? 0; ?></td>
            <td class="<?php echo ($_SESSION['fraud_stats']['transfer_count'] ?? 0) > 5 ? 'status-danger' : 'status-ok'; ?>">
                <?php echo ($_SESSION['fraud_stats']['transfer_count'] ?? 0) > 5 ? '⚠️ Risque élevé' : '✅ Normal'; ?>
            </td>
        </tr>
        <tr>
            <td>Dernier virement</td>
            <td><?php echo $_SESSION['fraud_stats']['last_transfer_time'] ? date('H:i:s', $_SESSION['fraud_stats']['last_transfer_time']) : 'Aucun'; ?></td>
            <td>-</td>
        </tr>
        <tr>
            <td>Bénéficiaires uniques</td>
            <td><?php echo count($_SESSION['fraud_stats']['recipients'] ?? []); ?></td>
            <td class="<?php echo count($_SESSION['fraud_stats']['recipients'] ?? []) > 3 ? 'status-danger' : 'status-ok'; ?>">
                <?php echo count($_SESSION['fraud_stats']['recipients'] ?? []) > 3 ? '⚠️ Multiples bénéficiaires' : '✅ Normal'; ?>
            </td>
        </tr>
        <tr>
            <td>Tentatives échouées</td>
            <td><?php echo $_SESSION['fraud_stats']['failed_attempts'] ?? 0; ?></td>
            <td class="<?php echo ($_SESSION['fraud_stats']['failed_attempts'] ?? 0) >= 3 ? 'status-danger' : 'status-ok'; ?>">
                <?php echo ($_SESSION['fraud_stats']['failed_attempts'] ?? 0) >= 3 ? '⚠️ Multiples échecs' : '✅ Normal'; ?>
            </td>
        </tr>
        <tr>
            <td>Montant total journalier</td>
            <td><?php echo number_format($_SESSION['fraud_stats']['total_amount_today'] ?? 0, 2); ?> €</td>
            <td class="<?php echo ($_SESSION['fraud_stats']['total_amount_today'] ?? 0) > 5000 ? 'status-danger' : 'status-ok'; ?>">
                <?php echo ($_SESSION['fraud_stats']['total_amount_today'] ?? 0) > 5000 ? '⚠️ Limite approchée' : '✅ Normal'; ?>
            </td>
        </tr>
    </table>
    
    <h2>🎯 Scénarios de Test de Fraude</h2>
    <div class="test-grid">
        
        <!-- TEST 1: MONTANT ÉLEVÉ -->
        <div class="test-card high">
            <div class="test-title">💰 TEST 01 - Montant Élevé</div>
            <div class="test-desc">Virement de 15 000€ - Devrait déclencher une alerte HIGH/CRITICAL</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="DUPONT">
                <input type="hidden" name="prenom_benificiaire" value="Jean">
                <input type="hidden" name="RIB" value="123456789012345678901234">
                <input type="hidden" name="montant" value="15000">
                <button type="submit" class="test-button">🚀 Tester 15 000€</button>
            </form>
        </div>
        
        <!-- TEST 2: VIREMENT RAPIDE -->
        <div class="test-card high">
            <div class="test-title">⚡ TEST 02 - Virement Rapide</div>
            <div class="test-desc">Deux virements en moins de 60 secondes - Détection HIGH_VELOCITY</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="MARTIN">
                <input type="hidden" name="prenom_benificiaire" value="Pierre">
                <input type="hidden" name="RIB" value="111111111111111111111111">
                <input type="hidden" name="montant" value="100">
                <button type="submit" class="test-button">⚡ Premier virement (rapide)</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 10px;">
                <input type="hidden" name="nom_benificiaire" value="MARTIN">
                <input type="hidden" name="prenom_benificiaire" value="Pierre">
                <input type="hidden" name="RIB" value="111111111111111111111111">
                <input type="hidden" name="montant" value="200">
                <button type="submit" class="test-button">⚡ Second virement (immédiat)</button>
            </form>
        </div>
        
        <!-- TEST 3: BÉNÉFICIAIRE INCONNU -->
        <div class="test-card medium">
            <div class="test-title">❓ TEST 03 - Bénéficiaire Inconnu</div>
            <div class="test-desc">Bénéficiaire non existant dans la base - Détection UNKNOWN_BENEFICIARY</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="XXXXXXXXXX">
                <input type="hidden" name="prenom_benificiaire" value="YYYYYYYYYY">
                <input type="hidden" name="RIB" value="999999999999999999999999">
                <input type="hidden" name="montant" value="500">
                <button type="submit" class="test-button">❓ Bénéficiaire inexistant</button>
            </form>
        </div>
        
        <!-- TEST 4: MULTIPLES BÉNÉFICIAIRES -->
        <div class="test-card high">
            <div class="test-title">👥 TEST 04 - Multiples Bénéficiaires</div>
            <div class="test-desc">Virement vers 4 bénéficiaires différents - Détection MULTIPLE_RECIPIENTS</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="BENEF1">
                <input type="hidden" name="prenom_benificiaire" value="Test1">
                <input type="hidden" name="RIB" value="111111111111111111111111">
                <input type="hidden" name="montant" value="100">
                <button type="submit" class="test-button">👤 Bénéficiaire 1</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 5px;">
                <input type="hidden" name="nom_benificiaire" value="BENEF2">
                <input type="hidden" name="prenom_benificiaire" value="Test2">
                <input type="hidden" name="RIB" value="222222222222222222222222">
                <input type="hidden" name="montant" value="100">
                <button type="submit" class="test-button">👤 Bénéficiaire 2</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 5px;">
                <input type="hidden" name="nom_benificiaire" value="BENEF3">
                <input type="hidden" name="prenom_benificiaire" value="Test3">
                <input type="hidden" name="RIB" value="333333333333333333333333">
                <input type="hidden" name="montant" value="100">
                <button type="submit" class="test-button">👤 Bénéficiaire 3</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 5px;">
                <input type="hidden" name="nom_benificiaire" value="BENEF4">
                <input type="hidden" name="prenom_benificiaire" value="Test4">
                <input type="hidden" name="RIB" value="444444444444444444444444">
                <input type="hidden" name="montant" value="100">
                <button type="submit" class="test-button">👤 Bénéficiaire 4 (Risque)</button>
            </form>
        </div>
        
        <!-- TEST 5: TROP DE VIREMENTS -->
        <div class="test-card medium">
            <div class="test-title">📊 TEST 05 - Trop de Virements</div>
            <div class="test-desc">Plus de 5 virements dans la session - Détection EXCESSIVE_TRANSFERS</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="COMPTE1">
                <input type="hidden" name="prenom_benificiaire" value="Test">
                <input type="hidden" name="RIB" value="555555555555555555555555">
                <input type="hidden" name="montant" value="50">
                <button type="submit" class="test-button">📊 Virement #6+</button>
            </form>
        </div>
        
        <!-- TEST 6: MONTANT TRÈS ÉLEVÉ + NUIT -->
        <div class="test-card critical">
            <div class="test-title">🌙 TEST 06 - Nuit + Montant Énorme</div>
            <div class="test-desc">Transaction nocturne (simulée) + 50 000€ - Score CRITICAL, devrait bloquer</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="NIGHT">
                <input type="hidden" name="prenom_benificiaire" value="User">
                <input type="hidden" name="RIB" value="777777777777777777777777">
                <input type="hidden" name="montant" value="50000">
                <button type="submit" class="test-button" style="background:#dc3545;">🌙 SIMULATION NUIT + 50K€ (CRITICAL)</button>
            </form>
        </div>
        
        <!-- TEST 7: TENTATIVES ÉCHOUÉES -->
        <div class="test-card medium">
            <div class="test-title">❌ TEST 07 - Tentatives Échouées</div>
            <div class="test-desc">3 tentatives avec données invalides - Détection MULTIPLE_FAILED_TRANSFERS</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="">
                <input type="hidden" name="prenom_benificiaire" value="">
                <input type="hidden" name="RIB" value="xxx">
                <input type="hidden" name="montant" value="abc">
                <button type="submit" class="test-button">❌ Tentative #1 (invalide)</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 5px;">
                <input type="hidden" name="nom_benificiaire" value="">
                <input type="hidden" name="prenom_benificiaire" value="">
                <input type="hidden" name="RIB" value="xxx">
                <input type="hidden" name="montant" value="abc">
                <button type="submit" class="test-button">❌ Tentative #2 (invalide)</button>
            </form>
            <form action="virement_process.php" method="POST" target="_blank" style="margin-top: 5px;">
                <input type="hidden" name="nom_benificiaire" value="">
                <input type="hidden" name="prenom_benificiaire" value="">
                <input type="hidden" name="RIB" value="xxx">
                <input type="hidden" name="montant" value="abc">
                <button type="submit" class="test-button">❌ Tentative #3 (invalide)</button>
            </form>
        </div>
        
        <!-- TEST 8: MONTANT JOURNALIER -->
        <div class="test-card high">
            <div class="test-title">📅 TEST 08 - Limite Journalière</div>
            <div class="test-desc">Dépasser 10 000€ dans la journée - Détection DAILY_LIMIT_EXCEEDED</div>
            <form action="virement_process.php" method="POST" target="_blank">
                <input type="hidden" name="nom_benificiaire" value="DAILY">
                <input type="hidden" name="prenom_benificiaire" value="Test">
                <input type="hidden" name="RIB" value="888888888888888888888888">
                <input type="hidden" name="montant" value="11000">
                <button type="submit" class="test-button">📅 Ajouter 11 000€ (dépassement)</button>
            </form>
        </div>
    </div>
    
    <h2>📁 Vérifier les logs collectés</h2>
    <div class="test-card low" style="margin-top: 10px;">
        <div class="test-title">📂 Fichiers CSV générés</div>
        <div class="test-desc">Les fraudes sont automatiquement collectées dans le dossier data/</div>
        <pre>
📁 Chemin: C:\xamppv1\htdocs\banque\Banque-Unity\data\
📄 Fichiers: collector_AAAA-MM-JJ.csv

Chaque fraude est enregistrée avec:
- attack_type = "Fraud Transfer"
- severity = CRITICAL/HIGH/MEDIUM/LOW
- transaction_amount = montant du virement
- beneficiary_risk = niveau de risque
- suspicious_pattern_score = score de fraude
        </pre>
    </div>
    
    <h2>🔍 Comment interpréter les résultats</h2>
    <table>
        <tr><th>Score Fraude</th><th>Niveau</th><th>Action</th></tr>
        <tr><td>≥ 70</td><td style="color:#dc3545;">CRITICAL</td><td>❌ Transaction BLOQUÉE, collecte forcée</td></tr>
        <tr><td>40 - 69</td><td style="color:#fd7e14;">HIGH</td><td>⚠️ Alerte, collecte, mais transaction autorisée</td></tr>
        <tr><td>20 - 39</td><td style="color:#ffc107;">MEDIUM</td><td>⚠️ Surveillance, collecte uniquement</td></tr>
        <tr><td>0 - 19</td><td style="color:#28a745;">LOW</td><td>✅ Transaction normale</td></tr>
    </table>
    
    <h2>🧪 Procédure de Test Complète</h2>
    <pre>
1. Ouvrez cette page dans un onglet: test_fraud.php
2. Ouvrez un deuxième onglet avec: Dashboard.php (pour voir les transactions)
3. Exécutez les tests dans l'ordre:
   - Test 01: Vérifier le log HIGH_AMOUNT
   - Test 02: Vérifier HIGH_VELOCITY
   - Test 03: Vérifier UNKNOWN_BENEFICIARY
   - Test 04: Vérifier MULTIPLE_RECIPIENTS
   - Test 06: Vérifier le BLOCAGE (transaction refusée)
4. Vérifiez les fichiers CSV dans /data/
5. Vérifiez les logs de sécurité
    </pre>
</div>
</body>
</html>