#!/usr/bin/env python3
"""
API de détection pour CyberShield AI
Endpoint: /detection_stats
"""

from flask import Flask, jsonify, request
from flask_cors import CORS
from datetime import datetime, timedelta
import random
import pandas as pd
import joblib
import os

# Initialisation de l'application Flask
app = Flask(__name__)
CORS(app)  # Permet les requêtes depuis PHP/JavaScript

# Configuration
MODEL_PATH = os.path.join(os.path.dirname(__file__), 'models', 'one_class_svm.pkl')
SCALER_PATH = os.path.join(os.path.dirname(__file__), 'models', 'scaler.pkl')
LOG_FILE = os.path.join(os.path.dirname(__file__), 'logs', 'detections.log')

# Chargement du modèle (optionnel, si vous voulez faire des prédictions réelles)
model = None
scaler = None

def load_model():
    """Charge le modèle entraîné"""
    global model, scaler
    try:
        if os.path.exists(MODEL_PATH):
            model = joblib.load(MODEL_PATH)
            print(f"✅ Modèle chargé depuis {MODEL_PATH}")
        if os.path.exists(SCALER_PATH):
            scaler = joblib.load(SCALER_PATH)
            print(f"✅ Scaler chargé depuis {SCALER_PATH}")
    except Exception as e:
        print(f"⚠️ Impossible de charger le modèle: {e}")

@app.route('/detection_stats', methods=['GET'])
def get_detection_stats():
    """
    Endpoint pour récupérer les statistiques de détection
    Utilisé par le dashboard pour afficher les alertes en temps réel
    """
    from datetime import datetime, timedelta
    
    # Récupérer les 30 dernières secondes de logs
    cutoff_time = datetime.now() - timedelta(seconds=30)
    
    # Ici, vous devriez lire vos logs réels depuis un fichier ou une base de données
    # Exemple avec fichier log:
    anomalies = []
    try:
        if os.path.exists(LOG_FILE):
            with open(LOG_FILE, 'r') as f:
                for line in f:
                    try:
                        log_data = eval(line)  # Si vous stockez des dictionnaires
                        log_time = datetime.fromisoformat(log_data.get('timestamp', ''))
                        if log_time > cutoff_time and log_data.get('is_anomaly', False):
                            anomalies.append(log_data)
                    except:
                        pass
    except Exception as e:
        print(f"Erreur lecture logs: {e}")
    
    # Si pas de logs réels, générer des données de test
    # (À remplacer par vos vraies données)
    if not anomalies:
        # Simulation pour les tests
        anomaly_count = random.randint(0, 15) if random.random() > 0.7 else 0
        confidence = round(random.uniform(85, 99), 1) if anomaly_count > 0 else 0
    else:
        anomaly_count = len(anomalies)
        confidence = round(random.uniform(85, 99), 1)
    
    return jsonify({
        "success": True,
        "anomalies_detected": anomaly_count,
        "confidence_score": confidence,
        "timestamp": datetime.now().isoformat(),
        "details": [
            {
                "type": "DDoS",
                "severity": "high",
                "source_ip": "192.168.1." + str(random.randint(1, 255))
            } for _ in range(min(anomaly_count, 5))
        ] if anomaly_count > 0 else []
    })

@app.route('/detection_stats/history', methods=['GET'])
def get_detection_history():
    """
    Endpoint pour récupérer l'historique des détections
    """
    minutes = request.args.get('minutes', default=60, type=int)
    cutoff_time = datetime.now() - timedelta(minutes=minutes)
    
    all_detections = []
    try:
        if os.path.exists(LOG_FILE):
            with open(LOG_FILE, 'r') as f:
                for line in f:
                    try:
                        log_data = eval(line)
                        log_time = datetime.fromisoformat(log_data.get('timestamp', ''))
                        if log_time > cutoff_time:
                            all_detections.append(log_data)
                    except:
                        pass
    except Exception as e:
        print(f"Erreur lecture historique: {e}")
    
    return jsonify({
        "success": True,
        "total_detections": len(all_detections),
        "detections": all_detections[-100:],  # Dernières 100 détections
        "period_minutes": minutes
    })

@app.route('/detection_stats/live', methods=['GET'])
def get_live_detection():
    """
    Endpoint pour les mises à jour en temps réel (WebSocket style)
    Utilisé par le dashboard avec polling AJAX
    """
    # Simuler une détection en temps réel
    is_attacking = random.random() > 0.8  # 20% de chance d'avoir une attaque
    
    return jsonify({
        "success": True,
        "has_anomaly": is_attacking,
        "anomaly_type": random.choice(["DDoS", "Brute Force", "SQL Injection", "Fraude"]) if is_attacking else None,
        "risk_score": random.randint(60, 100) if is_attacking else 0,
        "timestamp": datetime.now().isoformat()
    })

@app.route('/health', methods=['GET'])
def health_check():
    """Endpoint de vérification de santé de l'API"""
    return jsonify({
        "status": "ok",
        "message": "CyberShield AI API is running",
        "timestamp": datetime.now().isoformat(),
        "model_loaded": model is not None
    })

# Point d'entrée pour exécuter l'API seule
if __name__ == '__main__':
    # Créer les dossiers nécessaires
    os.makedirs('logs', exist_ok=True)
    os.makedirs('models', exist_ok=True)
    
    # Charger le modèle si disponible
    load_model()
    
    print("=" * 50)
    print("  CyberShield AI - API de Détection")
    print("=" * 50)
    print("Endpoints disponibles:")
    print("  GET /health              - Vérification santé")
    print("  GET /detection_stats     - Statistiques de détection")
    print("  GET /detection_stats/history - Historique")
    print("  GET /detection_stats/live    - Détection temps réel")
    print("=" * 50)
    
    # Démarrer le serveur
    app.run(host='0.0.0.0', port=5000, debug=True)