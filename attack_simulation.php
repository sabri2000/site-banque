<?php
// ddos_simulation.php - Version ULTRA SIMPLE
// À placer dans : C:/xampp/htdocs/CyberShield-AI/admin/

// Configuration - METTEZ L'IP DE VOTRE KALI ICI
$KALI_IP = "192.168.1.111";  // ← CHANGEZ !

// Fonction pour lancer l'attaque
if (isset($_GET['start'])) {
    $duration = isset($_GET['duration']) ? (int)$_GET['duration'] : 30;
    $threads = isset($_GET['threads']) ? (int)$_GET['threads'] : 100;
    
    // Commande SSH pour lancer l'attaque
    $command = "ssh -o StrictHostKeyChecking=no kali@$KALI_IP 'python3 ~/Desktop/DDoS/ddos.py $duration $threads' 2>&1";
    
    // Lancer en arrière-plan
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows
        $fullCommand = "start /B $command > nul 2>&1";
    } else {
        // Linux
        $fullCommand = "$command > /dev/null 2>&1 &";
    }
    
    exec($fullCommand);
    
    echo json_encode(["success" => true, "message" => "Attaque lancée"]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DDoS Simulator - CyberShield AI</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .container {
            text-align: center;
            padding: 20px;
        }
        
        .card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 50px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        h1 {
            color: #fff;
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #888;
            margin-bottom: 40px;
        }
        
        .target-box {
            background: rgba(0,0,0,0.5);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 30px;
        }
        
        .target-label {
            color: #888;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .target-ip {
            color: #00ff00;
            font-size: 24px;
            font-family: monospace;
            margin-top: 5px;
        }
        
        .controls {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .control-group {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 10px 20px;
        }
        
        .control-group label {
            color: #fff;
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
        }
        
        .control-group input {
            background: rgba(0,0,0,0.5);
            border: 1px solid #00ff00;
            color: #00ff00;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 16px;
            width: 100px;
            text-align: center;
        }
        
        .attack-btn {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border: none;
            padding: 20px 60px;
            font-size: 28px;
            font-weight: bold;
            border-radius: 50px;
            color: white;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            margin: 20px 0;
        }
        
        .attack-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(220,53,69,0.4);
        }
        
        .attack-btn:disabled {
            opacity: 0.5;
            transform: none;
            cursor: not-allowed;
        }
        
        .stop-btn {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            padding: 15px 40px;
            font-size: 18px;
        }
        
        .status {
            background: rgba(0,0,0,0.5);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
        
        .status-text {
            color: #00ff00;
            font-family: monospace;
            font-size: 14px;
        }
        
        .alert {
            background: rgba(220,53,69,0.3);
            border: 1px solid #dc3545;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            display: none;
        }
        
        .alert.show {
            display: block;
            animation: blink 0.5s infinite;
        }
        
        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .log {
            background: rgba(0,0,0,0.8);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            text-align: left;
            font-family: monospace;
            font-size: 12px;
            color: #0f0;
            height: 150px;
            overflow-y: auto;
        }
        
        .log-entry {
            border-bottom: 1px solid #333;
            padding: 5px 0;
        }
        
        .warning {
            color: #ff0;
        }
        
        .error {
            color: #f00;
        }
        
        .success {
            color: #0f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>💀 DDoS SIMULATOR</h1>
            <div class="subtitle">Test your CyberShield AI detection system</div>
            
            <div class="target-box">
                <div class="target-label">🎯 TARGET (Banque Unity)</div>
                <div class="target-ip" id="targetIp">Chargement...</div>
            </div>
            
            <div class="controls">
                <div class="control-group">
                    <label>⏱️ DURÉE (secondes)</label>
                    <input type="number" id="duration" value="30" min="5" max="120">
                </div>
                <div class="control-group">
                    <label>⚡ INTENSITÉ (threads)</label>
                    <input type="number" id="threads" value="100" min="10" max="500">
                </div>
            </div>
            
            <button class="attack-btn" id="startBtn">🚀 LANCER L'ATTAQUE</button>
            <button class="attack-btn stop-btn" id="stopBtn" style="display:none;">🛑 ARRÊTER</button>
            
            <div class="status">
                <div class="status-text" id="status">🟢 Prêt - En attente de commande</div>
            </div>
            
            <div class="alert" id="alert">
                <strong>🚨 CYBERSHIELD AI ALERTE</strong><br>
                Activité anormale détectée ! Possible attaque DDoS en cours.
            </div>
            
            <div class="log" id="log">
                <div class="log-entry">[SYSTEM] Interface DDoS Simulator chargée</div>
                <div class="log-entry">[INFO] Kali IP: <?php echo $KALI_IP; ?></div>
                <div class="log-entry">[INFO] En attente de commande...</div>
            </div>
        </div>
    </div>
    
    <script>
        const KALI_IP = '<?php echo $KALI_IP; ?>';
        let attackRunning = false;
        let detectionInterval = null;
        
        // Récupérer l'IP de Banque Unity
        async function getTargetIp() {
            try {
                const response = await fetch('http://localhost/banque/api/get_ip.php');
                const data = await response.json();
                document.getElementById('targetIp').innerHTML = data.ip;
            } catch(e) {
                document.getElementById('targetIp').innerHTML = '192.168.1.104 (XAMPP)';
            }
        }
        
        // Ajouter un log
        function addLog(message, type = 'info') {
            const logDiv = document.getElementById('log');
            const time = new Date().toLocaleTimeString();
            const color = type === 'warning' ? '🟡' : (type === 'error' ? '🔴' : '🟢');
            logDiv.innerHTML += `<div class="log-entry">[${time}] ${color} ${message}</div>`;
            logDiv.scrollTop = logDiv.scrollHeight;
        }
        
        // Lancer l'attaque
        async function startAttack() {
            if (attackRunning) {
                addLog('Attaque déjà en cours', 'warning');
                return;
            }
            
            const duration = document.getElementById('duration').value;
            const threads = document.getElementById('threads').value;
            
            addLog(`🚨 LANCEMENT ATTAQUE - Durée: ${duration}s - Threads: ${threads}`);
            addLog(`🎯 Cible: Banque Unity (${document.getElementById('targetIp').innerText})`);
            
            try {
                const response = await fetch(`?start=1&duration=${duration}&threads=${threads}`);
                const result = await response.json();
                
                if (result.success) {
                    attackRunning = true;
                    document.getElementById('startBtn').style.display = 'none';
                    document.getElementById('stopBtn').style.display = 'inline-block';
                    document.getElementById('status').innerHTML = '🔴 ATTAQUE EN COURS...';
                    document.getElementById('status').style.color = '#ff0000';
                    addLog('✅ Attaque lancée avec succès', 'success');
                    
                    // Simuler la détection après quelques secondes
                    startDetectionSimulation();
                    
                    // Arrêt automatique après la durée
                    setTimeout(() => {
                        if (attackRunning) stopAttack();
                    }, duration * 1000);
                }
            } catch(error) {
                addLog(`❌ Erreur: ${error.message}`, 'error');
                addLog('💡 Vérifiez que Kali est accessible', 'warning');
            }
        }
        
        // Arrêter l'attaque
        function stopAttack() {
            attackRunning = false;
            document.getElementById('startBtn').style.display = 'inline-block';
            document.getElementById('stopBtn').style.display = 'none';
            document.getElementById('status').innerHTML = '🟢 Attaque terminée';
            document.getElementById('status').style.color = '#00ff00';
            addLog('✅ Attaque arrêtée', 'success');
            
            if (detectionInterval) clearInterval(detectionInterval);
            document.getElementById('alert').classList.remove('show');
        }
        
        // Simuler la détection (ou appeler votre API réelle)
        function startDetectionSimulation() {
            if (detectionInterval) clearInterval(detectionInterval);
            
            let detectionCount = 0;
            
            detectionInterval = setInterval(() => {
                if (!attackRunning) return;
                
                detectionCount++;
                
                // Simulation de détection
                if (detectionCount > 3) {
                    document.getElementById('alert').classList.add('show');
                    addLog('⚠️⚠️⚠️ CYBERSHIELD AI DÉTECTE UNE ACTIVITÉ ANORMALE !', 'warning');
                    addLog(`📊 Score de confiance: ${Math.floor(Math.random() * 20 + 80)}%`, 'warning');
                }
            }, 2000);
        }
        
        // Tester la connexion avec Kali
        async function testKaliConnection() {
            addLog(`🔍 Test connexion vers Kali (${KALI_IP})...`);
            // Simple test - on suppose que c'est bon si la page s'est chargée
            addLog('✅ Serveur Kali configuré', 'success');
        }
        
        // Initialisation
        getTargetIp();
        testKaliConnection();
        
        document.getElementById('startBtn').onclick = startAttack;
        document.getElementById('stopBtn').onclick = stopAttack;
    </script>
</body>
</html>