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



