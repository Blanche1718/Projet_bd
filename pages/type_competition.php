<?php
session_start(); // on démarre la session pour pouvoir utiliser les variables de session

// pour les requetes ou pour faire appel à des tables/colonnes de la base utilise les noms en minuscules, 
$reponse=$_SESSION['reponse'] ?? ''; // declaration de la variable de session qui va nous permettre d'afficher les messages dans une session et eviter qu'elle soit statique à chaque rechargement
unset($_SESSION['reponse']); // on supprime la variable de session pour qu'elle ne soit pas affichée à chaque rechargement de la page
// on va inclure le fichier de connexion à la base de données
require_once __DIR__ .'/../config/connexion_bd.php'; 

//Enregistrement d'un type de compétition
if($_SERVER ['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='creer_type_competition'){ // on va vérifier si la methode envoyé par le formulaire est POST
	$libelle=trim($_POST['libelle'] ?? '');
	if ($libelle===''){
		$reponse="Veuillez saisir un libellé";
	}else{
		$save_data=pg_query_params($connexion, 'insert into typecompetition(libelle) values($1) ON CONFLICT(libelle) DO NOTHING', [$libelle]); // on va utiliser la fonction pg_query_params() pour inserer les données dans la base de données et ON CONFLIT pour ne pas avoir de warning sur la page si la donnée existe déjà en base
		if ($save_data===false){
			$reponse="Erreur lors de l'enregistrement du type de compétition";
		}else{
			if (pg_affected_rows($save_data)===0){
				$reponse="Ce type de compétition existe déjà";
			}else{
			$_SESSION['reponse'] = 'Type de compétition enregistré.';
			header('Location: type_competition.php');
			exit;
			} 
		}
	}
}

// Modifier le type de compétition 
if($_SERVER ['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='modifier_type_competition'){ // on va vérifier si la methode envoyé par le formulaire est POST
   $idTypeCompet = filter_var($_POST['idtypecompet'] ?? '',FILTER_VALIDATE_INT);//ici je recupère l'id pour savoir quel libelle modifié dans la base
    $libelle=trim($_POST['libelle'] ?? '');
    if ( $idTypeCompet===false || $idTypeCompet<=0 || $libelle===''){
        $reponse="Veuillez saisir un libellé";
    }else{
        $update_data=pg_query_params($connexion, 'update typecompetition set libelle=$1 where idtypecompet=$2', [$libelle, $idTypeCompet]); // on va utiliser la fonction pg_query_params() pour inserer les données dans la base de données
        if ($update_data===false){
            $reponse="Erreur lors de la modification du type de compétition";
        }else{
            if (pg_affected_rows($update_data)===0){
                $reponse="Ce type de compétition n'existe pas";
            }else{
            $_SESSION['reponse'] = 'Type de compétition modifié.';
            header('Location: type_competition.php');
            exit;
            } 
        }
    }
}


// on recupere les types de competitions
$liste_types_competitions=pg_query($connexion, "select idtypecompet,libelle from TypeCompetition order by libelle");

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
<p>
	<a href="/../index.php">Accueil</a>
</p>

<h2>Liste des types de compétitions</h2>
<!-- afficher la liste des types de compétitions et au niveau de chaque type on aura un bouton supprimer et un bouton modifier -->
<table border="4">
    <tr>
        <th>Libellé</th>
        <th>Actions</th>
    </tr>
    <?php while ($type_competition=pg_fetch_array($liste_types_competitions)): ?>
    
    </tr>
    <tr>
    <td colspan="2">
        <form method="post" action="type_competition.php">
            <input type="hidden" name="action" value="modifier_type_competition">
            <input type="hidden" name="idtypecompet"
                   value="<?= (int) $type_competition['idtypecompet'] ?>">

            <label>
                Libellé :
                <input type="text" name="libelle"
                       value="<?= htmlspecialchars($type_competition['libelle'], ENT_QUOTES, 'UTF-8') ?>"
                       required>
            </label>

            <button type="submit">Enregistrer la modification</button>
        </form>

        <form method="post" action="type_competition.php" style="display:inline;">
            <input type="hidden" name="action" value="supprimer_type_competition">
            <input type="hidden" name="idtypecompet"
                   value="<?= (int) $type_competition['idtypecompet'] ?>">
            <button type="submit">Supprimer</button>
        </form>
    </td>
</tr>
    <?php endwhile; ?>
</table>



<h2>Enregistrer un type de compétition</h2>
<form method="post" action="type_competition.php">
	<input type="hidden" name="action" value="creer_type_competition">

	<label for="libelle">Libellé :</label>
	<input type="text" id="libelle" name="libelle" required>

	<button type="submit">Enregistrer le type de compétition</button>
</form>

<!-- <h2>Modifier un type de compétition</h2>
<form method="post" action="type_competition.php">
    <input type="hidden" name="action" value="modifier_type_competition">
    <label for="idtypecompet">Sélectionnez un type de compétition :</label>
</form> -->

   
