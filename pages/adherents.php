<?php
session_start();  // on démarre la session pour pouvoir utiliser les variables de session
// pour les requetes ou pour faire appel à des tables/colonnes de la base utilise les noms en minuscules,
// on va inclure le fichier de connexion à la base de données
require_once __DIR__ . '/../config/connexion_bd.php';

//Enregistrer un nouvel adherent

if (isset($_POST["action"]) && $_POST["action"] == "ajouter_adherent") {
    $nom = trim($_POST["nom"] ?? '');
    $prenom = trim($_POST["prenom"] ?? '');
    $date_naissance = trim($_POST["date_naissance"] ?? '');
    $sexe = trim($_POST["sexe"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $telephone = trim($_POST["telephone"] ?? '');
    $adresse = trim($_POST["adresse"] ?? '');

    $requeteInsert = "INSERT INTO Adherent (nom, prenom, date_naissance, sexe, email, telephone, adresse) VALUES ($1, $2, $3, $4, $5, $6, $7)";
    $resInsert = pg_query_params(
        $connexion,
        $requeteInsert,
        array($nom, $prenom, $date_naissance, $sexe, $email, $telephone, $adresse)
    );

    if (!$resInsert) {
        $_SESSION['reponse'] = "Erreur SQL";
    } else {
        $_SESSION['reponse'] = "Adherent ajoute.";
    }

    header("Location: adherents.php");
    exit;
}

//supprimer un adherent
if (isset($_POST["action"]) && $_POST["action"] == "supprimer_adherent") {
    if (isset($_POST["ida"])) {
        $idaSuppr = $_POST["ida"];
        $requeteSuppr = "DELETE FROM Adherent WHERE ida = $1";
        $resSuppr = pg_query_params($connexion, $requeteSuppr, array($idaSuppr));

        if (!$resSuppr) {
            $_SESSION['reponse'] = "Erreur SQL lors de la suppression (l'adherent est peut-etre lie a d'autres tables).";
        } else {
            $_SESSION['reponse'] = "Adherent supprime.";
        }
    }

    header("Location: adherents.php");
    exit;
}

// Enregistrement des modifications d'un adherent
if (isset($_POST["action"]) && $_POST["action"] == "modifier_adherent") {
    $idaModif = "";
    $nomModif = "";
    $prenomModif = "";
    $dateNaissModif = "";
    $sexeModif = "";
    $emailModif = "";
    $telModif = "";
    $adrModif = "";

    if (isset($_POST["ida"])) {
        $idaModif = $_POST["ida"];
    }
    if (isset($_POST["nom"])) {
        $nomModif = $_POST["nom"];
    }
    if (isset($_POST["prenom"])) {
        $prenomModif = $_POST["prenom"];
    }
    if (isset($_POST["date_naissance"])) {
        $dateNaissModif = $_POST["date_naissance"];
    }
    if (isset($_POST["sexe"])) {
        $sexeModif = $_POST["sexe"];
    }
    if (isset($_POST["email"])) {
        $emailModif = $_POST["email"];
    }
    if (isset($_POST["telephone"])) {
        $telModif = $_POST["telephone"];
    }
    if (isset($_POST["adresse"])) {
        $adrModif = $_POST["adresse"];
    }

    $requeteUpdate = "UPDATE Adherent SET nom = $1, prenom = $2, date_naissance = $3, sexe = $4, email = $5, telephone = $6, adresse = $7 WHERE ida = $8";
    $resUpdate = pg_query_params(
        $connexion,
        $requeteUpdate,
        array($nomModif, $prenomModif, $dateNaissModif, $sexeModif, $emailModif, $telModif, $adrModif, $idaModif)
    );

    if (!$resUpdate) {
        $_SESSION['reponse'] = "Erreur SQL lors de la modification.";
    } else {
        $_SESSION['reponse'] = "Adherent modifie.";
    }

    header("Location: adherents.php");
    exit;
}

$reponse = $_SESSION['reponse'] ?? ''; // declaration de la variable de session qui va nous permettre d'afficher les messages dans une session et eviter qu'elle soit statique à chaque rechargement
unset($_SESSION['reponse']); // on supprime la variable de session pour qu'elle ne soit pas affichée à chaque rechargement de la page
?>

<p>
    <a href="../index.php">Retour a l'accueil</a>
</p>
<link rel="stylesheet" href="../style.css">
<?php if ($reponse !== ''): ?>
    <p><?= htmlspecialchars($reponse) ?></p>
<?php endif; ?>

<?php
// Recuperation des informations de l'adherent selectionne via $_GET["modifier"]
$adherentAModifier = false;
if (isset($_GET["modifier"])) {
    $idChoisi = $_GET["modifier"];
    $resChoisi = pg_query_params($connexion, "SELECT * FROM Adherent WHERE ida = $1", array($idChoisi));
    if ($resChoisi) {
        $adherentAModifier = pg_fetch_array($resChoisi);
    }
}
?>

<?php 
//AFFICHER CA SI UN ADHERENT A ETE SELECTIONNE POUR MODIFICATION
if ($adherentAModifier) { ?>
<h2>Modifier l'adherent #<?= $adherentAModifier["ida"] ?></h2>
<form method="post" action="adherents.php">
<input type="hidden" name="action" value="modifier_adherent">
<input type="hidden" name="ida" value="<?= $adherentAModifier["ida"] ?>">
<table border=0>
<tr>
<td>Nom</td>
<td><input type="text" name="nom" value="<?= $adherentAModifier["nom"] ?>"></td>
</tr>
<tr>
<td>Prenom</td>
<td><input type="text" name="prenom" value="<?= $adherentAModifier["prenom"] ?>"></td>
</tr>
<tr>
<td>Date de naissance</td>
<td><input type="text" name="date_naissance" value="<?= $adherentAModifier["date_naissance"] ?>"></td>
</tr>
<tr>
<td>Sexe</td>
<td><input type="text" name="sexe" value="<?= $adherentAModifier["sexe"] ?>"></td>
</tr>
<tr>
<td>Email</td>
<td><input type="text" name="email" value="<?= $adherentAModifier["email"] ?>"></td>
</tr>
<tr>
<td>Telephone</td>
<td><input type="text" name="telephone" value="<?= $adherentAModifier["telephone"] ?>"></td>
</tr>
<tr>
<td>Adresse</td>
<td><input type="text" name="adresse" value="<?= $adherentAModifier["adresse"] ?>"></td>
</tr>
<tr>
<td colspan=2><input type="submit" value="Enregistrer les modifications"></td>
</tr>
</table>
</form>
<?php } ?>

<h2>Enregistrer un nouvel adherent</h2>

<form method="post" action="adherents.php">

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
    <input type="email" id="email" name="email" required>

    <label for="telephone">Téléphone :</label>
    <input type="tel" id="telephone" name="telephone" required>

    <label for="adresse">Adresse :</label>
    <textarea id="adresse" name="adresse"></textarea>
    <!-- <input type="adresse" id="adresse" name="adresse"> -->

    <button type="submit" name="action" value="ajouter_adherent">Enregistrer l'adherent</button>

</form>


<?php
//Afficher la liste des adherents
$requeteSelect = "SELECT * FROM Adherent ORDER BY nom";
$resultSelect = pg_query($connexion, $requeteSelect);
?>




<h2>Liste des adherents</h2>
<?php
if ($resultSelect) {
    echo "<table border=1>";
    echo "<tr>";
    //echo "<th>ID</th>";
    echo "<th>Nom</th>";
    echo "<th>Prenom</th>";
    echo "<th>Date de naissance</th>";
    echo "<th>Sexe</th>";
    echo "<th>Email</th>";
    echo "<th>Telephone</th>";
    echo "<th>Adresse</th>";
    echo "<th>Date d'adhesion</th>";
    echo "<th>Actions</th>";
    echo "</tr>";

    while ($ligne = pg_fetch_array($resultSelect)) {
        $ida = $ligne["ida"];
        $nom = $ligne["nom"];
        $prenom = $ligne["prenom"];
        $date_naissance = $ligne["date_naissance"];
        $sexe = $ligne["sexe"];
        $email = $ligne["email"];
        $telephone = $ligne["telephone"];
        $adresse = $ligne["adresse"];
        $date_adhesion = $ligne["date_adhesion"];

        echo "<tr>";
        //echo "<td>$ida</td>";
        echo "<td>$nom</td>";
        echo "<td>$prenom</td>";
        echo "<td>$date_naissance</td>";
        echo "<td>$sexe</td>";
        echo "<td>$email</td>";
        echo "<td>$telephone</td>";
        echo "<td>$adresse</td>";
        echo "<td>$date_adhesion</td>";
        echo "<td>";
        echo "<a href=\"cours.php?ida=$ida\">Voir plus</a> ";
        echo "<a href=\"adherents.php?modifier=$ida\">Modifier</a> ";
        echo "<form method=\"post\" action=\"adherents.php\" onsubmit=\"return confirm('Voulez-vous vraiment supprimer cet adherent ?');\">";
        echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_adherent\">";
        echo "<input type=\"hidden\" name=\"ida\" value=\"$ida\" >";
        echo "<input type=\"submit\" value=\"Supprimer\">";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "Erreur de requete.";
}
?>