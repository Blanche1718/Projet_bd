<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

//AJOUTER UN INTERVENANT
if (isset($_POST["action"]) && $_POST["action"] == "ajouter_intervenant") {
    $nom = trim($_POST["nom"] ?? '');
    $prenom = trim($_POST["prenom"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $telephone = trim($_POST["telephone"] ?? '');
    $specialite = trim($_POST["specialite"] ?? '');
    $date_naissance = trim($_POST["date_naissance"] ?? '');
    $sexe = trim($_POST["sexe"] ?? '');
    $adresse = trim($_POST["adresse"] ?? '');

    $sqlInsert = "INSERT INTO intervenant (nom, prenom, email, telephone, specialite, date_naissance, sexe, adresse)
                  VALUES ($1, $2, $3, $4, $5, $6, $7, $8)";
    $resInsert = pg_query_params(
        $connexion,
        $sqlInsert,
        array($nom, $prenom, $email, $telephone, $specialite, $date_naissance, $sexe, $adresse)
    );

    if (!$resInsert) {
        $_SESSION['reponse'] = "Erreur SQL lors de l'ajout (email peut-etre deja utilise).";
    } else {
        $_SESSION['reponse'] = "Intervenant ajoute.";
    }

    header("Location: intervenants.php");
    exit;
}

// SUPPRIMER UN INTERVENANT (interdit s'il est lie a un cours)
if (isset($_POST["action"]) && $_POST["action"] == "supprimer_intervenant") {
    $idiSuppr = trim($_POST["idi"] ?? '');

    if ($idiSuppr != "") {
        $resCheck = pg_query_params(
            $connexion,
            "SELECT COUNT(*) AS nb FROM cours WHERE idi = $1",
            array($idiSuppr)
        );
        $rowCheck = $resCheck ? pg_fetch_array($resCheck) : false;
        $nbCours = $rowCheck ? (int)$rowCheck["nb"] : 0;

        if ($nbCours > 0) {
            $_SESSION['reponse'] = "Cet intervenant est relie a un cours, supprimez d'abord le cours.";
        } else {
            $resSuppr = pg_query_params(
                $connexion,
                "DELETE FROM intervenant WHERE idi = $1",
                array($idiSuppr)
            );

            if (!$resSuppr) {
                $_SESSION['reponse'] = "Cet intervenant est relie a un cours, supprimez d'abord le cours.";
            } else {
                $_SESSION['reponse'] = "Intervenant supprime.";
            }
        }
    }

    header("Location: intervenants.php");
    exit;
}

// MODIFIER UN INTERVENANT
if (isset($_POST["action"]) && $_POST["action"] == "modifier_intervenant") {
    $idiModif = trim($_POST["idi"] ?? '');
    $nomModif = trim($_POST["nom"] ?? '');
    $prenomModif = trim($_POST["prenom"] ?? '');
    $emailModif = trim($_POST["email"] ?? '');
    $telephoneModif = trim($_POST["telephone"] ?? '');
    $dateNaissModif = trim($_POST["date_naissance"] ?? '');
    $sexeModif = trim($_POST["sexe"] ?? '');
    $adresseModif = trim($_POST["adresse"] ?? '');

    $sqlUpdate = "UPDATE intervenant
                  SET nom = $1, prenom = $2, email = $3, telephone = $4,
                      date_naissance = $5, sexe = $6, adresse = $7
                  WHERE idi = $8";
    $resUpdate = pg_query_params(
        $connexion,
        $sqlUpdate,
        array($nomModif, $prenomModif, $emailModif, $telephoneModif, $dateNaissModif, $sexeModif, $adresseModif, $idiModif)
    );

    if (!$resUpdate) {
        $_SESSION['reponse'] = "Erreur SQL lors de la modification.";
    } else {
        $_SESSION['reponse'] = "Intervenant modifie.";
    }

    header("Location: intervenants.php");
    exit;
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// Disciplines existantes pour le select de specialite
$disciplines = array();
$resDisc = pg_query($connexion, "SELECT idd, nom FROM discipline ORDER BY nom");
if ($resDisc) {
    while ($dRow = pg_fetch_array($resDisc)) {
        $disciplines[] = $dRow["nom"];
    }
}

// Recuperation de l'intervenant a modifier
$intervenantAModifier = false;
if (isset($_GET["modifier"])) {
    $idChoisi = $_GET["modifier"];
    $resChoisi = pg_query_params($connexion, "SELECT * FROM intervenant WHERE idi = $1", array($idChoisi));
    if ($resChoisi) {
        $intervenantAModifier = pg_fetch_array($resChoisi);
    }
}

// Liste des intervenants
$resultSelect = pg_query($connexion, "SELECT * FROM intervenant ORDER BY nom, prenom");
?>
<html>
<head>
<title>Asso Sport - Intervenants</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<p>
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse !== ''): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if ($intervenantAModifier): ?>
<h2>Modifier l'intervenant #<?= htmlspecialchars($intervenantAModifier["idi"]) ?></h2>
<form method="post" action="intervenants.php">
<input type="hidden" name="action" value="modifier_intervenant">
<input type="hidden" name="idi" value="<?= htmlspecialchars($intervenantAModifier["idi"]) ?>">
<table border=0>
<tr>
<td>Nom</td>
<td><input type="text" name="nom" value="<?= htmlspecialchars($intervenantAModifier["nom"]) ?>" required></td>
</tr>
<tr>
<td>Prenom</td>
<td><input type="text" name="prenom" value="<?= htmlspecialchars($intervenantAModifier["prenom"]) ?>" required></td>
</tr>
<tr>
<td>Email</td>
<td><input type="email" name="email" value="<?= htmlspecialchars($intervenantAModifier["email"]) ?>" required></td>
</tr>
<tr>
<td>Telephone</td>
<td><input type="text" name="telephone" value="<?= htmlspecialchars($intervenantAModifier["telephone"]) ?>"></td>
</tr>
<tr>
</tr>
<tr>
<td>Date de naissance</td>
<td><input type="date" name="date_naissance" value="<?= htmlspecialchars($intervenantAModifier["date_naissance"]) ?>" required></td>
</tr>
<tr>
<td>Sexe</td>
<td>
    <select name="sexe" required>
        <option value="M" <?= ($intervenantAModifier["sexe"] === "M") ? "selected" : "" ?>>Masculin</option>
        <option value="F" <?= ($intervenantAModifier["sexe"] === "F") ? "selected" : "" ?>>Feminin</option>
    </select>
</td>
</tr>
<tr>
<td>Adresse</td>
<td><input type="text" name="adresse" value="<?= htmlspecialchars($intervenantAModifier["adresse"]) ?>"></td>
</tr>
<tr>
<td colspan=2><input type="submit" value="Enregistrer les modifications"></td>
</tr>
</table>
</form>
<?php endif; ?>

<h2>Enregistrer un nouvel intervenant</h2>
<form method="post" action="intervenants.php">
    <label for="nom">Nom :</label>
    <input type="text" id="nom" name="nom" required>

    <label for="prenom">Prenom :</label>
    <input type="text" id="prenom" name="prenom" required>

    <label for="email">Email :</label>
    <input type="email" id="email" name="email" required>

    <label for="telephone">Telephone :</label>
    <input type="tel" id="telephone" name="telephone">

    <label for="specialite">Specialite :</label>
    <select id="specialite" name="specialite">
        <option value="">Choisir une discipline</option>
        <?php foreach ($disciplines as $disc): ?>
            <option value="<?= htmlspecialchars($disc) ?>"><?= htmlspecialchars($disc) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="date_naissance">Date de naissance :</label>
    <input type="date" id="date_naissance" name="date_naissance" required>

    <label for="sexe">Sexe :</label>
    <select id="sexe" name="sexe" required>
        <option value="">Choisir un sexe</option>
        <option value="M">Masculin</option>
        <option value="F">Feminin</option>
    </select>

    <label for="adresse">Adresse :</label>
    <textarea id="adresse" name="adresse"></textarea>

    <button type="submit" name="action" value="ajouter_intervenant">Enregistrer l'intervenant</button>
</form>

<h2>Liste des intervenants</h2>
<?php
if ($resultSelect) {
    echo "<table border=1>";
    echo "<tr>";
    echo "<th>Nom</th>";
    echo "<th>Prenom</th>";
    echo "<th>Email</th>";
    echo "<th>Telephone</th>";
    echo "<th>Specialite</th>";
    echo "<th>Date de naissance</th>";
    echo "<th>Sexe</th>";
    echo "<th>Adresse</th>";
    echo "<th>Cours associes</th>";
    echo "<th>Actions</th>";
    echo "</tr>";

    while ($ligne = pg_fetch_array($resultSelect)) {
        $idi = $ligne["idi"];

        $coursAssocies = array();
        $resCoursInt = pg_query_params(
            $connexion,
            "SELECT d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin
             FROM cours c
             JOIN discipline d ON c.idd = d.idd
             WHERE c.idi = $1
             ORDER BY c.jour, c.heure_debut",
            array($idi)
        );
        if ($resCoursInt) {
            while ($cInt = pg_fetch_array($resCoursInt)) {
                $coursAssocies[] = $cInt;
            }
        }

        echo "<tr>";
        echo "<td>" . htmlspecialchars($ligne["nom"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["prenom"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["email"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["telephone"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["specialite"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["date_naissance"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["sexe"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["adresse"]) . "</td>";

        // Colonne Cours associes
        echo "<td>";
        if (count($coursAssocies) == 0) {
            echo "Aucun cours";
        } else {
            echo "<ul>";
            foreach ($coursAssocies as $ca) {
                $label = $ca["discipline"] . " (" . $ca["niveau"] . ", j" . $ca["jour"] . " " . $ca["heure_debut"] . "-" . $ca["heure_fin"] . ")";
                echo "<li>" . htmlspecialchars($label) . "</li>";
            }
            echo "</ul>";
        }
        echo "</td>";

        // Actions
        echo "<td>";
        echo "<a href=\"intervenants.php?modifier=" . htmlspecialchars($idi) . "\">Modifier</a> ";
        echo "<form method=\"post\" action=\"intervenants.php\" onsubmit=\"return confirm('Voulez-vous vraiment supprimer cet intervenant ?');\">";
        echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_intervenant\">";
        echo "<input type=\"hidden\" name=\"idi\" value=\"" . htmlspecialchars($idi) . "\">";
        echo "<input type=\"submit\" value=\"Supprimer\">";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "Erreur de requete.";
}

pg_close($connexion);
?>
</body>
</html>