<?php
session_start(); // on démarre la session pour pouvoir utiliser les variables de session

// pour les requetes ou pour faire appel à des tables/colonnes de la base utilise les noms en minuscules, 
$reponse=$_SESSION['reponse'] ?? ''; // declaration de la variable de session qui va nous permettre d'afficher les messages dans une session et eviter qu'elle soit statique à chaque rechargement
unset($_SESSION['reponse']); // on supprime la variable de session pour qu'elle ne soit pas affichée à chaque rechargement de la page
// on va inclure le fichier de connexion à la base de données
require_once __DIR__ .'/../config/connexion_bd.php'; 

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
//Enregistrement d'une compétition
if($_SERVER ['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='creer_competition'){ // on va vérifier si la methode envoyé par le formulaire est POST et si l'action est bien "creer_competition" pour savoir si c'est le formulaire d'enregistrement de compétition qui a été soumis
	// si la methode envoyé par le formulaire est POST, on va récupérer les données du formulaire et les insérer dans la base de données
	$nom=trim($_POST['nom'] ?? '');
	$date=trim($_POST['date'] ?? ''); // en vrai trim() ici n'est pas vraiment necssaire parce que bon l'utilisateur choisit la date dans ce qu'on propose mais bonnnn je garde quand meme 
	$lieu=trim($_POST['lieu'] ?? '');
	$idTypeCompet=filter_var($_POST['idTypeCompet'] ?? '', FILTER_VALIDATE_INT); // là en mode vu que le form il envoie une chaine de caractere la fonction va permettre de le convertir en entier et si jamais c'est pas un entier, la fonction va renvoyer false

	if ($nom==='' || $date==='' || $lieu==='' || $idTypeCompet===false || $idTypeCompet<=0){
		$reponse="Veuillez verifier les informations saisies";
	}else{
		$save_data=pg_query_params($connexion, 'insert into competition(nom, date, lieu, idtypecompet) values($1,$2,$3,$4) ON CONFLICT(nom,date,lieu) DO NOTHING', [$nom,$date,$lieu,$idTypeCompet]); // on va utiliser la fonction pg_query_params() pour inserer les données dans la base de données et ON CONFLIT pour ne pas avoir de warning sur la page si la donnée existe déjà en base 
		if ($save_data===false){
			$reponse="Erreur lors de l'enregistrement de la compétition";
		}else{
			if (pg_affected_rows($save_data)===0){
				$reponse="Cette compétition existe déjà";
			}else{
			$_SESSION['reponse'] = 'Compétition enregistrée.';
			header('Location: competition.php');
			exit;
			}
		}
	}
}

// Enregistrement d'un membre à une compétition
if($_SERVER ['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='ajouter_membre'){ // on va vérifier si la methode envoyé par le formulaire est POST et si l'action est bien "ajouter_membre" pour savoir si c'est le formulaire d'enregistrement de membre à une compétition qui a été soumis
	// si la methode envoyé par le formulaire est POST, on va récupérer les données du formulaire et les insérer dans la base de données
	$idMembres=$_POST['idMembres'] ?? []; // on recupere les membres selectionnés dans le formulaire
	$idCompetition=filter_var($_POST['idCompetition'] ?? '', FILTER_VALIDATE_INT);
	// on va vérifier si les données sont valides
	if (!is_array($idMembres) || empty($idMembres) || $idCompetition===false || $idCompetition<=0){
		$reponse="Choisis une compétition et au moins un  membre.";
	}else{

		$membresAjouter=0;
		$membresExistants=0;
		$erreur=false;
		foreach($idMembres as $idMembre){
			$idMembre=filter_var($idMembre,FILTER_VALIDATE_INT); //on va verifier que chaque idMembre est bien un entier
			// si idMembre===false c'est à dire que ce n'est pas un entier
			if ($idMembre===false || $idMembre<=0){
				$erreur=true;
				break; // on sort de la boucle si on a une erreur
			}
			$save_data=pg_query_params($connexion, 'insert into participationcompetition(ida, idcompet) values($1,$2) ON CONFLICT(ida, idcompet) DO NOTHING', [$idMembre,$idCompetition]);
			if ($save_data===false){
				$erreur=true;
				break; // on sort de la boucle si on a une erreur
			}
			if (pg_affected_rows($save_data)===1){
				$membresAjouter++; // on incremente le compteur de membres ajoutés
			}else{
				$membresExistants++; // on incremente le compteur de membres existants
			}
		}
		if ($erreur){
			$reponse="Erreur lors de l'ajout des membres";
		}else{
			$_SESSION['reponse'] = "$membresAjouter membre(s) ajouté(s) à la compétition.";
			if ($membresExistants > 0){
				$_SESSION['reponse'] .= " $membresExistants membre(s) participe(nt) déjà à cette compétition.";
			}
			header('Location: competition.php');
			exit;
		}
	}
}
// on recupere les types de competitions
$liste_types_competitions=pg_query($connexion, "select idtypecompet,libelle from TypeCompetition order by libelle");
// afficher la liste des compétitions avec leur type
$liste_competitions = pg_query($connexion,"select c.idcompet, c.nom, c.date, c.lieu, t.libelle from Competition as c natural join TypeCompetition as t order by c.date");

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
// Liste des membres du clubs
$liste_membres=pg_query($connexion, "select ida, nom, prenom from adherent order by ida asc");

?>

<!-- Si le message renvoyé lors de l'enregistrement n'est pas nul on l'affiche -->
<?php if (!empty($reponse)): ?>
	<p><?= htmlspecialchars($reponse, ENT_QUOTES, 'UTF-8') ?></p>

	<script>
		// Code JavaScript pour gérer l'affichage du message
		setTimeout(()=>{
			document.getElementById('reponse') ?.remove(); // on supprime le message après 5 secondes
		} , 5000);
	</script>
<?php endif; ?>

<!-- Lien vers l'acceuil -->
<!-- <p>
	<a href="/../index.php">Accueil</a>
</p>

<h2>Enregistrer un type de compétition</h2>
<form method="post" action="competition.php">
	<input type="hidden" name="action" value="creer_type_competition">

	<label for="libelle">Libellé :</label>
	<input type="text" id="libelle" name="libelle" required>

	<button type="submit">Enregistrer le type de compétition</button>
</form> -->


<p>
	<a href="/../index.php">Accueil</a>
	<a href="type_competition.php">Gestion des Types de Compétitions</a>

</p>

<h2>Enregistrer une compétition</h2>

<form method="post" action="competition.php">
	<input type="hidden" name="action" value="creer_competition">

<label for="nom">Nom :</label>
<input type="text" id="nom" name="nom" required>

<label for="date">Date :</label>
<input type="date" id="date" name="date" required>

<label for="lieu">Lieu :</label>
<input type="text" id="lieu" name="lieu" required>

<label for="idTypeCompet">Type de compétition :</label>
<select id="idTypeCompet" name="idTypeCompet" required>
	// là je vais mettre l'option "Choisir un type " mais vu que sa valeur est nulle, il ne sera pas envoyé comme type 

	<option value="">Choisir un type</option>
	// là ce que je vais faire c'est que je vais parcourir la liste des types de compétitions que j'ai récupéré plus tôt et je vais créer une option que je vais afficher dans le menu deroulant pour chaque type de compétition dans la liste
	<?php 
	while ($type_competition=pg_fetch_array($liste_types_competitions)){ ?>
		<option value="<?= (int) $type_competition['idtypecompet']?>">
			<?= htmlspecialchars($type_competition['libelle']) ?>
		</option>
	<?php } ?>

</select>

	<button type="submit">Enregistrer la compétition</button>
</form>
 
<!-- // Ajout d'un membre à une compétition -->

<h2>Ajouter des membres à une compétition</h2>
<form action="competition.php" method="post">
<input type="hidden" name="action" value="ajouter_membre"><!--  // pour distinguer les formulaires et savoir lequel a été soumis, on va mettre un champ caché qui va contenir l'action à effectuer-->
	
<!-- // on va afficher la liste des compétitions  -->
<label for="competition">Compétition :</label>
<select id="idCompetition" name="idCompetition" required>
	<option value="">Choisir une compétition</option>
	<?php 
	// on va parcourir la liste des compétitions que j'ai récupéré plus tôt et je vais créer une option que je vais afficher dans le menu deroulant pour chaque compétition dans la liste
	while ($competition=pg_fetch_array($liste_competitions)){ ?>
		<option value="<?= (int) $competition['idcompet']?>">
			<?= htmlspecialchars($competition['nom'], ENT_QUOTES, 'UTF-8') ?>
		
		</option>
	<?php } ?>
</select>


<!-- // on va afficher une liste des membres du club avec des cases à cocher pour permettre de cocher les cases de ceux qu'on veut ajouter à la compet --> 
 
<fieldset>
	<legend>Cocher les cases des membres que vous souhaitez ajouter à la compétition</legend>
	<!-- on fait une boucle pour recuperer chaque membre de la liste -->
	<?php 
	while ($membre=pg_fetch_array($liste_membres)){ ?>
		<label>
			<input type="checkbox" name="idMembres[]" value="<?= (int) $membre['ida'] ?>">
			<?= htmlspecialchars($membre['nom'], ENT_QUOTES, 'UTF-8') ?>
			<?= htmlspecialchars($membre['prenom'], ENT_QUOTES, 'UTF-8') ?>
		</label>
	<?php } ?>
</fieldset>
	<button type="submit">Enregistrer</button>
</form>

	 




	<!-- <button type="submit">Enregistrer</button> -->
</form>
