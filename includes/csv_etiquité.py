import pandas as pd
import numpy as np
from datetime import datetime, timedelta
import random
import random
import socket
import struct

def random_public_ip():
    while True:
        # Génère un entier 32 bits (0 à 2^32-1)
        ip_int = random.randint(0, 2**32 - 1)
        
        # Exclure les plages privées et réservées
        # 10.0.0.0/8
        if (ip_int >> 24) == 10:
            continue
        # 172.16.0.0/12 (172.16.0.0 – 172.31.255.255)
        if (ip_int >> 20) == 0xAC1:  # 0xAC1 = 172.16 << 4
            continue
        # 192.168.0.0/16
        if (ip_int >> 16) == 0xC0A8:  # 0xC0A8 = 192.168
            continue
        # 127.0.0.0/8 (loopback)
        if (ip_int >> 24) == 127:
            continue
        # 169.254.0.0/16 (link-local)
        if (ip_int >> 16) == 0xA9FE:
            continue
        # 224.0.0.0/4 (multicast)
        if (ip_int >> 28) == 0xE:
            continue
        # 240.0.0.0/4 (réservé)
        if (ip_int >> 28) == 0xF:
            continue
        
        # Si on passe tous les tests, l'IP est publique
        return socket.inet_ntoa(struct.pack('!I', ip_int))

def calculate_severity(row):
    """Calcule la sévérité basée sur les métriques avec une approche probabiliste"""
    base_score = 0

    # Contributions probabilistes (pas déterministes)
    if row['requests_per_second'] > 5000 and random.random() < 0.7:
        base_score += 40
    elif row['requests_per_second'] > 1000 and random.random() < 0.6:
        base_score += 20

    if row['response_time_ms'] > 5000 and random.random() < 0.8:
        base_score += random.choice([20, 30, 40])

    if row['sql_error_count'] > 10 and random.random() < 0.9:
        base_score += random.choice([40, 50, 60])
    elif row['sql_error_count'] > 5 and random.random() < 0.7:
        base_score += random.choice([20, 25, 30])

    if row['suspicious_pattern_score'] > 0.8 and random.random() < 0.85:
        base_score += random.randint(30, 50)

    if row['failed_login_per_min'] > 20 and random.random() < 0.95:
        base_score += random.choice([50, 60, 70])
    elif row['failed_login_per_min'] > 10 and random.random() < 0.8:
        base_score += random.choice([25, 30, 35])

    if row.get('Content_hash_change', False) and random.random() < 0.9:
        base_score += random.choice([60, 70, 80])

    if row['beneficiary_risk'] > 0.8 and random.random() < 0.95:
        base_score += random.choice([70, 80, 90])
    elif row['beneficiary_risk'] > 0.5 and random.random() < 0.8:
        base_score += random.choice([35, 40, 45])

    # Fraude par carte : règles supplémentaires (montant élevé, vitesse, alerte géo)
    if row['Transaction_amount'] > 5000 and random.random() < 0.9:
        base_score += random.choice([50, 60, 70])
    elif row['Transaction_amount'] > 2000 and random.random() < 0.7:
        base_score += random.choice([30, 40, 50])

    if row['transaction_velocity'] > 50 and random.random() < 0.85:
        base_score += random.choice([40, 50, 60])
    elif row['transaction_velocity'] > 20 and random.random() < 0.6:
        base_score += random.choice([20, 30, 40])

    if row.get('geo_velocity_alerts', False) and random.random() < 0.8:
        base_score += random.choice([30, 40, 50])

    # Bruit final
    noise = random.randint(-10, 10)
    final_score = max(0, base_score + noise)

    # Conversion en sévérité avec un peu d'aléatoire
    if final_score >= 80:
        return random.choices(['Critical', 'High'], weights=[80, 20])[0]
    elif final_score >= 50:
        return random.choices(['High', 'Medium', 'Critical'], weights=[70, 20, 10])[0]
    elif final_score >= 20:
        return random.choices(['Medium', 'Low', 'High'], weights=[80, 15, 5])[0]
    else:
        return random.choices(['Low', 'Medium'], weights=[90, 10])[0]

def generate_coherent_data(n_lines=5000):
    data = []

    # Poids ajustés pour inclure CardFraud (0.05)
    attack_weights = [0.55, 0.1, 0.1, 0.1, 0.05, 0.05, 0.05]  # Normal, DDoS, SQLi, Bruteforce, Defacement, Banking, CardFraud
    attack_types = ['Normal', 'DDoS', 'SQLi', 'Bruteforce', 'Defacement', 'Banking', 'CardFraud']

    for i in range(n_lines):
        attack_type = random.choices(attack_types, weights=attack_weights)[0]
        row = {'attack_type': attack_type}

        # Génération des valeurs selon le type
        if attack_type == 'Normal':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/", "/login.php", "/sign_in.php", "/Dashboard.php", "/virement.php", "/historique_trans.php", "/2FA.php", "/logout.php", "/index.php"]),
                'requests_per_second': random.randint(0, 1000),
                'bandwidth_kbps': random.randint(0, 1000),
                'response_time_ms': random.randint(50, 500),
                'error_rate_5min': random.uniform(0.0, 0.02),
                'Country_count': random.randint(0, 5),
                'affected_endpoint': random.choice(["/", "/login.php", "/sign_in.php", "/Dashboard.php", "/virement.php", "/historique_trans.php", "/2FA.php", "/logout.php", "/index.php"]),
                'parameter_name': random.choice([None, "page", "sort", "category", "filter", "search", "view", "format"]),
                'http_method': random.choices(["GET", "POST", "PUT", "DELETE"])[0],
                'sql_error_count': random.randint(0, 5),
                'response_size_variation': random.uniform(0.8, 1.2),
                'suspicious_pattern_score': random.uniform(0, 0.3),
                'geo_velocity_alerts': False,
                'failed_login_per_min': random.randint(0, 2),
                'account_lockouts': random.randint(0, 2),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.0, 0.3),
                'payment_channel': random.choice(["Web", "Mobile", "Branch", "ATM"]),
                'Transaction_amount': random.uniform(10, 9000),
                'transaction_velocity': random.uniform(1.0, 10.0),
                'device_fingerprint_change': random.choices([True, False], weights=[95, 5])[0],
                'severity': ""
            })

        elif attack_type == 'DDoS':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/login_process.php", "/sign_in_process.php", "/virement_process.php", "/2FA_process.php", "/historique_trans.php", "/Dashboard.php", "/send_mailer.php"]),
                'requests_per_second': random.randint(1000, 10000000),
                'bandwidth_kbps': random.randint(1000, 1000000),
                'response_time_ms': random.randint(500, 10000),
                'error_rate_5min': random.uniform(0.3, 0.9),
                'Country_count': random.randint(5, 1000),
                'affected_endpoint': random.choice(["/", "/login_process.php", "/sign_in_process.php", "/virement_process.php", "/2FA_process.php", "/historique_trans.php", "/Dashboard.php", "/send_mailer.php"]),
                'parameter_name': random.choice([None, "page", "limit", "offset", "cache", "nocache", "session_id"]),
                'http_method': random.choices(["GET", "POST", "HEAD"], weights=[80, 15, 5])[0],
                'sql_error_count': random.randint(0, 5),
                'response_size_variation': random.uniform(0.8, 1.2),
                'suspicious_pattern_score': random.uniform(0, 0.3),
                'geo_velocity_alerts': True,
                'failed_login_per_min': random.randint(0, 2),
                'account_lockouts': random.randint(0, 2),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.0, 0.3),
                'payment_channel': random.choice(["Web", "Mobile", "Branch", "ATM"]),
                'Transaction_amount': random.uniform(10, 9000),
                'transaction_velocity': random.uniform(1.0, 10.0),
                'device_fingerprint_change': random.choices([True, False], weights=[95, 5])[0],
                'severity': ""
            })

        elif attack_type == 'SQLi':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/login_process.php", "/sign_in_process.php", "/virement_process.php", "/historique_trans.php"]),
                'requests_per_second': random.randint(0, 1000),
                'bandwidth_kbps': random.randint(0, 1000),
                'response_time_ms': random.randint(50, 500),
                'error_rate_5min': random.uniform(0.05, 0.3),
                'Country_count': random.randint(0, 5),
                'affected_endpoint': random.choice(["/login_process.php", "/sign_in_process.php", "/virement_process.php", "/historique_trans.php"]),
                'parameter_name': random.choice(["username", "password", "search", "q", "id", "email", "user_id", "product_id", "sort"]),
                'http_method': random.choices(["POST", "GET"], weights=[70, 30])[0],
                'sql_error_count': random.randint(5, 10000),
                'response_size_variation': random.uniform(2, 10000),
                'suspicious_pattern_score': random.uniform(0.7, 1),
                'geo_velocity_alerts': False,
                'failed_login_per_min': random.randint(0, 2),
                'account_lockouts': random.randint(0, 2),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.0, 0.3),
                'payment_channel': random.choice(["Web", "Mobile", "Branch", "ATM"]),
                'Transaction_amount': random.uniform(10, 9000),
                'transaction_velocity': random.uniform(1.0, 10.0),
                'device_fingerprint_change': random.choices([True, False], weights=[95, 5])[0],
                'severity': ""
            })

        elif attack_type == 'Bruteforce':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/login.php", "/login_process.php", "/2FA.php"]),
                'requests_per_second': random.randint(0, 1000),
                'bandwidth_kbps': random.randint(0, 1000),
                'response_time_ms': random.randint(50, 500),
                'error_rate_5min': random.uniform(0.4, 0.8),
                'Country_count': random.randint(0, 5),
                'affected_endpoint': random.choice(["/login.php", "/login_process.php", "/2FA.php"]),
                'parameter_name': random.choice(["username", "password", "email", "login", "user"]),
                'http_method': random.choices(["POST", "GET"], weights=[90, 10])[0],
                'sql_error_count': random.randint(0, 5),
                'response_size_variation': random.uniform(0.8, 1.2),
                'suspicious_pattern_score': random.uniform(0, 0.3),
                'geo_velocity_alerts': False,
                'failed_login_per_min': random.randint(3, 100000),
                'account_lockouts': random.randint(2, 100000),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.0, 0.3),
                'payment_channel': random.choice(["Web", "Mobile", "Branch", "ATM"]),
                'Transaction_amount': random.uniform(10, 9000),
                'transaction_velocity': random.uniform(1.0, 10.0),
                'device_fingerprint_change': random.choices([True, False], weights=[95, 5])[0],
                'severity': ""
            })

        elif attack_type == 'Defacement':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/", "/index.php", "/Dashboard.php"]),
                'requests_per_second': random.randint(0, 1000),
                'bandwidth_kbps': random.randint(0, 1000),
                'response_time_ms': random.randint(50, 500),
                'error_rate_5min': random.uniform(0.0, 0.05),
                'Country_count': random.randint(0, 5),
                'affected_endpoint': random.choice(["/", "/index.php", "/includes/", "/templates/", "/Dashboard.php"]),
                'parameter_name': random.choice(["file", "content", "title", "template", "theme", "upload", "path"]),
                'http_method': random.choices(["POST", "PUT", "GET"], weights=[60, 30, 10])[0],
                'sql_error_count': random.randint(0, 5),
                'response_size_variation': random.uniform(0.8, 1.2),
                'suspicious_pattern_score': random.uniform(0, 0.3),
                'geo_velocity_alerts': False,
                'failed_login_per_min': random.randint(0, 2),
                'account_lockouts': random.randint(0, 2),
                'critical_files_changed': True,
                'Content_hash_change': True,
                'File_modification': True,
                'suspicious_file_uploads': True,
                'beneficiary_risk': random.uniform(0.0, 0.3),
                'payment_channel': random.choice(["Web", "Mobile", "Branch", "ATM"]),
                'Transaction_amount': random.uniform(10, 9000),
                'transaction_velocity': random.uniform(1.0, 10.0),
                'device_fingerprint_change': random.choices([True, False], weights=[95, 5])[0],
                'severity': ""
            })

        elif attack_type == 'Banking':
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/virement.php", "/virement_process.php", "/Dashboard.php"]),
                'requests_per_second': random.randint(0, 1000),
                'bandwidth_kbps': random.randint(0, 1000),
                'response_time_ms': random.randint(50, 500),
                'error_rate_5min': random.uniform(0.1, 0.4),
                'Country_count': random.randint(0, 5),
                'affected_endpoint': random.choice(["/virement.php", "/virement_process.php", "/Dashboard.php"]),
                'parameter_name': random.choice(["amount", "recipient", "account", "currency", "description", "RIB", "cvv"]),
                'http_method': random.choices(["POST", "PUT"], weights=[80, 20])[0],
                'sql_error_count': random.randint(0, 5),
                'response_size_variation': random.uniform(0.8, 1.2),
                'suspicious_pattern_score': random.uniform(0, 0.3),
                'geo_velocity_alerts': True,
                'failed_login_per_min': random.randint(0, 2),
                'account_lockouts': random.randint(0, 2),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.7, 1.0),
                'payment_channel': random.choices(["Mobile", "Web"], weights=[60, 40])[0],
                'Transaction_amount': random.uniform(500, 10000),
                'transaction_velocity': random.uniform(20, 100),
                'device_fingerprint_change': random.choices([True, False], weights=[80, 20])[0],
                'severity': ""
            })

        elif attack_type == 'CardFraud':
            # Fraude par carte bancaire : montants élevés, vitesse anormale, alertes géographiques, canal inhabituel
            row.update({
                'Timestamp': (datetime.now() - timedelta(minutes=random.randint(0, 10080))).strftime('%Y-%m-%d %H:%M:%S'),
                'Source_ip': random_public_ip(),
                'Target_url': random.choice(["/paiement_carte.php", "/checkout.php", "/cb_paiement.php", "/api/paiement"]),
                'requests_per_second': random.randint(0, 500),  # Pas de forte charge réseau
                'bandwidth_kbps': random.randint(0, 500),
                'response_time_ms': random.randint(100, 800),
                'error_rate_5min': random.uniform(0.0, 0.1),
                'Country_count': random.randint(1, 3),  # Peut être multiple si VPN
                'affected_endpoint': random.choice(["/paiement_carte.php", "/checkout.php", "/cb_paiement.php"]),
                'parameter_name': random.choice(["card_number", "cvv", "expiry", "amount", "currency"]),
                'http_method': random.choices(["POST", "GET"], weights=[90, 10])[0],
                'sql_error_count': random.randint(0, 2),  # Pas de SQLi
                'response_size_variation': random.uniform(0.9, 1.1),
                'suspicious_pattern_score': random.uniform(0.6, 1.0),  # Élevé
                'geo_velocity_alerts': random.choices([True, False], weights=[80, 20])[0],  # Souvent vrai
                'failed_login_per_min': random.randint(0, 1),
                'account_lockouts': random.randint(0, 1),
                'critical_files_changed': False,
                'Content_hash_change': False,
                'File_modification': False,
                'suspicious_file_uploads': False,
                'beneficiary_risk': random.uniform(0.5, 1.0),  # Bénéficiaire suspect
                'payment_channel': random.choices(["ATM", "Mobile", "Web"], weights=[40, 40, 20])[0],  # Souvent ATM ou Mobile
                'Transaction_amount': random.uniform(2000, 15000),  # Montant élevé
                'transaction_velocity': random.uniform(20, 200),  # Vitesse élevée
                'device_fingerprint_change': random.choices([True, False], weights=[70, 30])[0],  # Changement d'appareil probable
                'severity': ""
            })

        # Calcul de la sévérité
        row['severity'] = calculate_severity(row)
        data.append(row)

    return pd.DataFrame(data)

# Génération du dataset avec 5000 lignes (vous pouvez modifier)
df = generate_coherent_data(5000)
df.to_csv('coherent_dataset.csv', index=False)
print("Dataset généré avec succès : coherent_dataset.csv")