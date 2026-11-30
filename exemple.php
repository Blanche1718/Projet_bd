<!DOCTYPE html>
<html>
<head>
<title>Mon premier document HTML</title>
</head>
<body>
<!--<p>Bonjour tout le monde ! Mon nom est Angelina Blanche KOFFI</p>-->
<?php
$con=pg_connect("host=serveur-etu.polytech-lille.fr user=akoffi port=5432 password=postgres dbname=tp_videoclub");

// Première requete
$liste_nom="select nomab,prenomab from abonne";
$result1 = pg_query ( $liste_nom);

$ligne=pg_fetch_array($result1);
//test si la ligne n'est pas vide
while ($ligne)
	{
	//affichage
	echo $ligne['nomab']." ".$ligne['prenomab']."<br>";
	//ligne suivante
	$ligne=pg_fetch_array($result1);
	}

// 	Deuxième requete

$liste_film="select titre,annee,nom,prenom,libelle from film natural join categorie natural join realisateur";

$result= pg_query($liste_film);

$ligne=pg_fetch_array($result);
//test si la ligne n'est pas vide

while ($ligne)
	{
	//affichage
	echo "<hr>".$ligne['titre']." ".$ligne['annee']." ".$ligne['prenom']." ".$ligne['prenom']." ".$ligne['libelle']."<br>";
	//ligne suivante
	$ligne=pg_fetch_array($result);
	}










?>
</html>




