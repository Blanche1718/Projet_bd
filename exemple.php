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






<!-- // on va afficher la liste des membres du club --> 
<label for="membre">Membre :</label>
<select id="idMembre" name="idMembre" required>
	<option value="">Choisir un membre</option>
	<?php 
	while ($membre=pg_fetch_array($liste_membres)){ ?>
		<option value="<?= (int) $membre['ida']?>">
			<?= htmlspecialchars($membre['nom'], ENT_QUOTES, 'UTF-8') ?>
			 <?= htmlspecialchars($membre['prenom'], ENT_QUOTES, 'UTF-8') ?>
		</option>
	<?php } ?>

</select>
<!-- <?php
require_once __DIR__ .'/connexion_bd.php';
require_once __DIR__ .'/competition.php';
?>
<!DOCTYPE html>
<html>
<head>
<title>Club Sportif</title>
</head>
<body>

</html> -->
<tr>
        <!-- afficher le libellé dans des champs qui deviennent modifiables lorsqu'on clique sur le bouton modifier ou supprimer -->
        <td><?= htmlspecialchars($type_competition['libelle'], ENT_QUOTES, 'UTF-8') ?></td>

        <td>
            <form method="post" action="type_competition.php" style="display:inline;">
                <input type="hidden" name="action" value="modifier_type_competition">
                <input type="hidden" name="idtypecompet" value="<?= (int) $type_competition['idtypecompet'] ?>">
                <button type="submit">Modifier</button>
            </form>
            <form method="post" action="type_competition.php" style="display:inline;">
                <input type="hidden" name="action" value="supprimer_type_competition">
                <input type="hidden" name="idtypecompet" value="<?= (int) $type_competition['idtypecompet'] ?>">
                <button type="submit">Supprimer</button>
            </form>
        </td>



//Enregistrement d'un type de compétition
// if($_SERVER ['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='creer_type_competition'){ // on va vérifier si la methode envoyé par le formulaire est POST
// 	$libelle=trim($_POST['libelle'] ?? '');
// 	if ($libelle===''){
// 		$reponse="Veuillez saisir un libellé";
// 	}else{
// 		$save_data=pg_query_params($connexion, 'insert into typecompetition(libelle) values($1) ON CONFLICT(libelle) DO NOTHING', [$libelle]); // on va utiliser la fonction pg_query_params() pour inserer les données dans la base de données et ON CONFLIT pour ne pas avoir de warning sur la page si la donnée existe déjà en base
// 		if ($save_data===false){
// 			$reponse="Erreur lors de l'enregistrement du type de compétition";
// 		}else{
// 			if (pg_affected_rows($save_data)===0){
// 				$reponse="Ce type de compétition existe déjà";
// 			}else{
// 			$_SESSION['reponse'] = 'Type de compétition enregistré.';
// 			header('Location: competition.php');
// 			exit;
// 			} 
// 		}
// 	}
// }

// // on va afficher une erreur quand la requete ne passe pas 
// if ( $liste_competitions==false){
// 	die("Oups!Erreur lors de la récupération des compétitions");
// }

// // si on a pas de données
// if(pg_num_rows($liste_competitions)===0){
// 	echo "Aucune compétition enregistrée";
// }

// // on va parcourir mtn le tableau et afficher chaque ligne
// while ($ligne_competition=pg_fetch_array($liste_competitions)){

// 	echo htmlspecialchars($ligne_competition['nom']).""
// 	.htmlspecialchars($ligne_competition['date'])." "
// 	.htmlspecialchars($ligne_competition['lieu'])." "
// 	.htmlspecialchars($ligne_competition['libelle'])."<br>";  

// }

<h2>Enregistrer un type de compétition</h2>
<form method="post" action="competition.php">
	<input type="hidden" name="action" value="creer_type_competition">

	<label for="libelle">Libellé :</label>
	<input type="text" id="libelle" name="libelle" required>

	<button type="submit">Enregistrer le type de compétition</button>
</form> -->