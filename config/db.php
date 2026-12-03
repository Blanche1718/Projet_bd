<?php
// Connexion a la base PostgreSQL locale asso_sport
$connect = pg_connect("host=localhost user=hel_boua password=postgres dbname=asso_sport");

if (!$connect) {
    echo "Erreur de connexion";
    exit;
}
?>