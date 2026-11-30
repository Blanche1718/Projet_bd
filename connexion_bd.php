<?php
$connexion=pg_connect("host=localhost user=postgres port=5432 password=postgres dbname=club_sportif");
if (!$connexion){
	echo "Oups!Erreur de connexion";
	exit;
}



?>
