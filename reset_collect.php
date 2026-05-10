<?php
// reset_collect.php
require_once 'includes/config.php';

reset_collect_session();

echo "✅ Marqueurs de session réinitialisés!<br>";
echo "<a href='check_collect.php'>Vérifier les collectes</a>";
?>