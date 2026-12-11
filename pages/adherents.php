<?php
session_start(); // on démarre la session pour pouvoir utiliser les variables de session
// pour les requetes ou pour faire appel à des tables/colonnes de la base utilise les noms en minuscules, 
$reponse=$_SESSION['reponse'] ?? ''; // declaration de la variable de session qui va nous permettre d'afficher les messages dans une session et eviter qu'elle soit statique à chaque rechargement
unset($_SESSION['reponse']); // on supprime la variable de session pour qu'elle ne soit pas affichée à chaque rechargement de la page
// on va inclure le fichier de connexion à la base de données
require_once __DIR__ .'/../config/connexion_bd.php';

//Enregistrer un nouvel adherent

if (isset($_POST["action"]) && $_POST["action"] == "ajouter_adherent") {
    $nom = trim($_POST["nom"]??'');
    $prenom = trim($_POST["prenom"]??'');
    $date_naissance = trim($_POST["date_naissance"]??'');
    $sexe = trim($_POST["sexe"]??'');
    $email = trim($_POST["email"]??'');
    $telephone = trim($_POST["telephone"]??'');
    $adresse = trim($_POST["adresse"]??'');

    $requeteInsert = "INSERT INTO Adherent (nom, prenom, date_naissance, sexe, email, telephone, adresse) VALUES ($1, $2, $3, $4, $5, $6, $7)";
    $resInsert = pg_query_params(
        $connexion,
        $requeteInsert,
        array($nom, $prenom, $date_naissance, $sexe, $email, $telephone, $adresse)
    );

    if (!$resInsert) {
        echo "Erreur SQL<br>";
    } else {
        echo "Adherent ajoute.<br>";
    }
}
?>

<h2>Enregistrer un nouvel adherent</h2>

<form method="post" action="adherents.php"></form>

    <label for="nom">Nom :</label>
    <input type="text" id="nom" name="nom" required>

    <label for="prenom">Prénom :</label>
    <input type="text" id="prenom" name="prenom" required>

    <label for="date_naissance">Date de naissance :</label>
    <input type="date" id="date_naissance" name="date_naissance" required>

    <label for="sexe">Sexe :</label>
    <select id="sexe" name="sexe" required>
        <option value="">Choisir un sexe</option>
        <option value="M">Masculin</option>
        <option value="F">Féminin</option>
    </select>

    <label for="email">Email :</label>
    <input type="email" id="email" name="email">

    <label for="telephone">Téléphone :</label>
    <input type="tel" id="telephone" name="telephone">

    <label for="adresse">Adresse :</label>
    <textarea id="adresse" name="adresse"></textarea>

    <button type="submit" name="action" value="ajouter_adherent">Enregistrer l'adherent</button>

</form>