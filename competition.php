<?php

require_once __DIR__ .'/connexion_bd.php'; 

// on recupere les types de competitions
$type_competitions=pg_query($connexion, "select idTypeCompet,libelle from TypeCompetition order by libelle");
// afficher la liste des compétitions avec leur type
$liste_competitions = pg_query($connexion,"select c.nom,c.date,c.lieu,t.libelle from Competition as c natural join TypeCompetition as t order by c.date");

// on va afficher une erreur quand la requete ne passe pas 
if ( $liste_competitions==false){
	die("Oups!Erreur lors de la récupération des compétitions");
}

// si on a pas de données
if(pg_num_rows($liste_competitions)===0){
	echo "Aucune compétition enregistrée";
}

// on va parcourir mtn le tableau et afficher chaque ligne
while ($ligne_competition=pg_fetch_array($liste_competitions)){

	echo htmlspecialchars($ligne_competition['nom']).""
	.htmlspecialchars($ligne_competition['date'])." "
	.htmlspecialchars($ligne_competition['lieu'])." "
	.htmlspecialchars($ligne_competition['libelle'])."<br>";  

}
?>

<h2>Créer uen compétition</h2>

<form method="post" action="competition.php">

<label for="nom">Nom :</label>
<input type="text" id="nom" name="nom" required>

<label for="date">Date :</label>
<input type="date" id="date" name="date" required>

<label for="lieu">Lieu :</label>
<input type="text" id="lieu" name="lieu" required>

<label for="idTypeCompet">Type de compétition :</label>
<select id="idTypeCompet" name="idTypeCompet" required>

<option>Type</option>

</form>





































