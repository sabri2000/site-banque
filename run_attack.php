<?php
if (isset($_POST['action']) && $_POST['action'] === 'start_ddos') {
    // Commande pour lancer le script Python
    // Utilisez 'python' ou 'python3' selon votre installation
    $command = 'python C:\\xampp\\htdocs\\CyberShield-AI\\scripts\\ddos_unity.py';
    
    // Exécute la commande en arrière-plan
    if (substr(php_uname(), 0, 7) == "Windows") {
        // Sous Windows, utilisez 'start /B' pour lancer sans fenêtre
        pclose(popen('start /B ' . $command . ' > NUL 2>&1', 'r'));
    } else {
        // Sous Linux, utilisez exec avec '> /dev/null &'
        exec($command . ' > /dev/null &');
    }
    
    echo json_encode(['status' => 'success', 'message' => 'Attaque lancée']);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'stop_ddos') {
    // Pour arrêter l'attaque, il faut tuer le processus Python
    if (substr(php_uname(), 0, 7) == "Windows") {
        exec('taskkill /F /IM python.exe');
    } else {
        exec('pkill -f ddos_unity.py');
    }
    echo json_encode(['status' => 'success', 'message' => 'Attaque arrêtée']);
    exit;
}
?>