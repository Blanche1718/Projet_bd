<?php
$config = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW);

$connexion = pg_connect(
    "host={$config['DB_HOST']} user={$config['DB_USER']} port={$config['DB_PORT']} password={$config['DB_PASSWORD']} dbname={$config['DB_NAME']}"
);
if (!$connexion){
	echo "Oups!Erreur de connexion";
	exit;
}



?>
