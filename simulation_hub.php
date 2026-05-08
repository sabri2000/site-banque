<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Simulation — Banque Unity</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@400;500;600&display=swap');
:root{--bg:#0d1117;--bg2:#161b22;--bd:#30363d;--tx:#e6edf3;--mu:#8b949e;--bl:#388bfd;--gr:#3fb950;--rd:#f85149;--or:#d29922;}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--tx);font-family:'IBM Plex Sans',sans-serif;padding:40px 20px;}
.wrap{max-width:860px;margin:0 auto;}
h1{font-family:'IBM Plex Mono',monospace;font-size:20px;color:var(--or);margin-bottom:6px;}
.sub{color:var(--mu);font-size:13px;margin-bottom:30px;}
.banner{background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.35);border-radius:8px;padding:11px 16px;font-size:13px;color:var(--or);margin-bottom:28px;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px;margin-bottom:32px;}
.card{background:var(--bg2);border:1px solid var(--bd);border-radius:12px;padding:22px;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-family:'IBM Plex Mono',monospace;font-weight:600;margin-bottom:12px;}
.bd{background:rgba(248,81,73,.12);color:var(--rd);border:1px solid rgba(248,81,73,.3);}
.bw{background:rgba(210,153,34,.12);color:var(--or);border:1px solid rgba(210,153,34,.3);}
.bg{background:rgba(63,185,80,.12);color:var(--gr);border:1px solid rgba(63,185,80,.3);}
.card h2{font-size:15px;font-weight:600;margin-bottom:8px;}
.card p{font-size:13px;color:var(--mu);line-height:1.6;margin-bottom:14px;}
ul{list-style:none;margin-bottom:18px;}
li{font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--mu);padding:4px 0;border-bottom:1px solid rgba(48,54,61,.5);display:flex;justify-content:space-between;}
li span{color:var(--tx);}
.btn{width:100%;padding:11px;border-radius:8px;border:none;font-family:'IBM Plex Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:opacity .15s;}
.btn:active{opacity:.8;} .btn:disabled{opacity:.45;cursor:not-allowed;}
.br{background:var(--rd);color:#fff;} .bor{background:var(--or);color:#000;} .bgr{background:var(--gr);color:#000;}
#result{background:var(--bg2);border:1px solid var(--bd);border-radius:12px;padding:22px;display:none;}
#result h3{font-family:'IBM Plex Mono',monospace;font-size:13px;color:var(--mu);margin-bottom:14px;}
.rv{font-size:20px;font-weight:700;font-family:'IBM Plex Mono',monospace;margin-bottom:14px;}
.rv.att{color:var(--rd);} .rv.ok{color:var(--gr);}
.rg{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:14px;}
.rm{background:var(--bg);border:1px solid var(--bd);border-radius:8px;padding:10px;}
.rl{font-size:11px;color:var(--mu);margin-bottom:3px;font-family:'IBM Plex Mono',monospace;}
.rv2{font-size:15px;font-weight:600;font-family:'IBM Plex Mono',monospace;}
pre{background:var(--bg);border:1px solid var(--bd);border-radius:8px;padding:14px;font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--mu);overflow-x:auto;max-height:220px;}
.spin{display:inline-block;width:14px;height:14px;border:2px solid var(--bd);border-top-color:var(--bl);border-radius:50%;animation:sp .7s linear infinite;vertical-align:middle;margin-right:6px;}
@keyframes sp{to{transform:rotate(360deg)}}
</style>
</head>
<body>
<div class="wrap">
  <h1>Simulation d'attaques — Admin</h1>
  <p class="sub">Envoie des transactions simulées à ton API Flask (port 5000) — /predict — et affiche la réponse ici.</p>
  <div class="banner">Chaque clic envoie une vraie requête POST à /predict avec les 11 features attendues par ton modèle.</div>

  <div class="grid">
    <div class="card">
      <span class="badge bd">BANKING FRAUD</span>
      <h2>Virement frauduleux</h2>
      <p>Vélocité très élevée + score suspect fort.</p>
      <ul>
        <li>transaction_velocity <span>95.0</span></li>
        <li>transaction_amount <span>8 500</span></li>
        <li>suspicious_pattern_score <span>0.72</span></li>
        <li>geo_velocity_alerts <span>6</span></li>
      </ul>
      <button class="btn br" onclick="simulate('banking')">Lancer simulation</button>
    </div>
    <div class="card">
      <span class="badge bw">CARD FRAUD</span>
      <h2>Fraude par carte</h2>
      <p>Vélocité extrême + geo_velocity max.</p>
      <ul>
        <li>transaction_velocity <span>170.0</span></li>
        <li>transaction_amount <span>12 000</span></li>
        <li>suspicious_pattern_score <span>0.85</span></li>
        <li>geo_velocity_alerts <span>8</span></li>
      </ul>
      <button class="btn bor" onclick="simulate('cardfr')">Lancer simulation</button>
    </div>
    <div class="card">
      <span class="badge bg">NORMAL</span>
      <h2>Transaction normale</h2>
      <p>Comportement légitime — valide l'absence de faux positif.</p>
      <ul>
        <li>transaction_velocity <span>2.0</span></li>
        <li>transaction_amount <span>200</span></li>
        <li>suspicious_pattern_score <span>0.05</span></li>
        <li>geo_velocity_alerts <span>0</span></li>
      </ul>
      <button class="btn bgr" onclick="simulate('normal')">Lancer simulation</button>
    </div>
  </div>

  <div id="result">
    <h3>// Résultat de la simulation</h3>
    <div id="rc"></div>
  </div>
</div>

<script>
function simulate(type) {
  const zone = document.getElementById('result');
  const rc   = document.getElementById('rc');
  zone.style.display = 'block';
  rc.innerHTML = '<span class="spin"></span> Envoi à Flask /predict...';

  fetch('process_simulation.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'type=' + type
  })
  .then(r => r.json())
  .then(data => {
    if (data.error) { rc.innerHTML = `<span style="color:#f85149">Erreur : ${data.error}<br><small>${data.detail||''}</small></span>`; return; }
    const atk = data.is_anomaly;
    const rc2 = data.risk_level === 'HIGH' ? '#f85149' : data.risk_level === 'MEDIUM' ? '#d29922' : '#3fb950';
    const sc  = data.anomaly_score > 60 ? '#f85149' : data.anomaly_score > 30 ? '#d29922' : '#3fb950';
    rc.innerHTML = `
      <div class="rv ${atk?'att':'ok'}">${atk ? '🚨 ATTAQUE DÉTECTÉE' : '✅ TRANSACTION NORMALE'}</div>
      <div class="rg">
        <div class="rm"><div class="rl">Type simulé</div><div class="rv2" style="color:#388bfd">${type.toUpperCase()}</div></div>
        <div class="rm"><div class="rl">Anomalie</div><div class="rv2" style="color:${atk?'#f85149':'#3fb950'}">${atk?'OUI':'NON'}</div></div>
        <div class="rm"><div class="rl">Score (0–100)</div><div class="rv2" style="color:${sc}">${data.anomaly_score??'N/A'}</div></div>
        <div class="rm"><div class="rl">Risque</div><div class="rv2" style="color:${rc2}">${data.risk_level??'N/A'}</div></div>
        <div class="rm"><div class="rl">Decision fn</div><div class="rv2">${data.decision_function??'N/A'}</div></div>
        <div class="rm"><div class="rl">Temps (ms)</div><div class="rv2">${data.processing_time_ms??'N/A'}</div></div>
      </div>
      <pre>${JSON.stringify(data, null, 2)}</pre>`;
  })
  .catch(err => {
    rc.innerHTML = `<span style="color:#f85149">Flask inaccessible sur le port 5000.<br><small>${err}</small></span>`;
  });
}
</script>
</body>
</html>
