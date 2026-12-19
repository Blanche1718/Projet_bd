<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

// AJOUTER UN LIEU
if (isset($_POST["action"]) && $_POST["action"] == "ajouter_lieu") {
    $nom = trim($_POST["nom"] ?? '');
    $adresse = trim($_POST["adresse"] ?? '');
    $capacite = (int)($_POST["capacite"] ?? 0);

    if ($nom === '' || $adresse === '' || $capacite <= 0) {
        $_SESSION['reponse'] = "Veuillez renseigner un nom, une adresse et une capacite strictement positive.";
    } else {
        $sqlInsert = "INSERT INTO lieu (nom, adresse, capacite)
                      VALUES ($1, $2, $3)";
        $resInsert = pg_query_params(
            $connexion,
            $sqlInsert,
            array($nom, $adresse, $capacite)
        );

        if (!$resInsert) {
            $_SESSION['reponse'] = "Erreur SQL lors de l'ajout (ce nom de lieu existe peut-etre deja).";
        } else {
            $_SESSION['reponse'] = "Lieu ajoute.";
        }
    }

    header("Location: lieu.php");
    exit;
}

//SUPPRIMER UN LIEU (interdit s'il est relie a un cours)
if (isset($_POST["action"]) && $_POST["action"] == "supprimer_lieu") {
    $idlSuppr = trim($_POST["idl"] ?? '');

    if ($idlSuppr !== '') {
        $resCheck = pg_query_params(
            $connexion,
            "SELECT COUNT(*) AS nb FROM cours WHERE idl = $1",
            array($idlSuppr)
        );
        $rowCheck = $resCheck ? pg_fetch_array($resCheck) : false;
        $nbCours = $rowCheck ? (int)$rowCheck["nb"] : 0;

        if ($nbCours > 0) {
            $_SESSION['reponse'] = "Ce lieu est relie a un cours, supprimez d'abord le cours.";
        } else {
            $resSuppr = pg_query_params(
                $connexion,
                "DELETE FROM lieu WHERE idl = $1",
                array($idlSuppr)
            );

            if (!$resSuppr) {
                $_SESSION['reponse'] = "Ce lieu est relie a un cours, supprimez d'abord le cours.";
            } else {
                $_SESSION['reponse'] = "Lieu supprime.";
            }
        }
    }

    header("Location: lieu.php");
    exit;
}

// MODIFIER UN LIEU
if (isset($_POST["action"]) && $_POST["action"] == "modifier_lieu") {
    $idlModif = trim($_POST["idl"] ?? '');
    $nomModif = trim($_POST["nom"] ?? '');
    $adresseModif = trim($_POST["adresse"] ?? '');
    $capaciteModif = (int)($_POST["capacite"] ?? 0);

    if ($idlModif === '' || $nomModif === '' || $adresseModif === '' || $capaciteModif <= 0) {
        $_SESSION['reponse'] = "Veuillez renseigner des valeurs valides (capacite > 0).";
    } else {
        $sqlUpdate = "UPDATE lieu
                      SET nom = $1, adresse = $2, capacite = $3
                      WHERE idl = $4";
        $resUpdate = pg_query_params(
            $connexion,
            $sqlUpdate,
            array($nomModif, $adresseModif, $capaciteModif, $idlModif)
        );

        if (!$resUpdate) {
            $_SESSION['reponse'] = "Erreur SQL lors de la modification (nom de lieu peut-etre deja utilise).";
        } else {
            $_SESSION['reponse'] = "Lieu modifie.";
        }
    }

    header("Location: lieu.php");
    exit;
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// Recuperation du lieu a modifier
$lieuAModifier = false;
if (isset($_GET["modifier"])) {
    $idChoisi = $_GET["modifier"];
    $resChoisi = pg_query_params($connexion, "SELECT * FROM lieu WHERE idl = $1", array($idChoisi));
    if ($resChoisi) {
        $lieuAModifier = pg_fetch_array($resChoisi);
    }
}

// Liste des lieux
$resultSelect = pg_query($connexion, "SELECT * FROM lieu ORDER BY nom");
?>
<html>
<head>
<title>Asso Sport - Lieux</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<p>
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse !== ''): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if ($lieuAModifier): ?>
<h2>Modifier le lieu #<?= htmlspecialchars($lieuAModifier["idl"]) ?></h2>
<form method="post" action="lieu.php">
<input type="hidden" name="action" value="modifier_lieu">
<input type="hidden" name="idl" value="<?= htmlspecialchars($lieuAModifier["idl"]) ?>">
<table border=0>
<tr>
<td>Nom</td>
<td><input type="text" name="nom" value="<?= htmlspecialchars($lieuAModifier["nom"]) ?>" required></td>
</tr>
<tr>
<td>Adresse</td>
<td><input type="text" name="adresse" value="<?= htmlspecialchars($lieuAModifier["adresse"]) ?>" required></td>
</tr>
<tr>
<td>Capacite</td>
<td><input type="number" name="capacite" min="1" value="<?= htmlspecialchars($lieuAModifier["capacite"]) ?>" required></td>
</tr>
<tr>
<td colspan=2><input type="submit" value="Enregistrer les modifications"></td>
</tr>
</table>
</form>
<?php endif; ?>

<h2>Ajouter un nouveau lieu</h2>
<form method="post" action="lieu.php">
    <label for="nom">Nom :</label>
    <input type="text" id="nom" name="nom" required>

    <label for="adresse">Adresse :</label>
    <input type="text" id="adresse" name="adresse" required>

    <label for="capacite">Capacite :</label>
    <input type="number" id="capacite" name="capacite" min="1" required>

    <button type="submit" name="action" value="ajouter_lieu">Enregistrer le lieu</button>
</form>

<h2>Liste des lieux</h2>
<?php
if ($resultSelect) {
    echo "<table border=1>";
    echo "<tr>";
    echo "<th>Nom</th>";
    echo "<th>Adresse</th>";
    echo "<th>Capacite</th>";
    echo "<th>Cours associes</th>";
    echo "<th>Actions</th>";
    echo "</tr>";

    while ($ligne = pg_fetch_array($resultSelect)) {
        $idl = $ligne["idl"];

        $coursAssocies = array();
        $resCoursLieu = pg_query_params(
            $connexion,
            "SELECT d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin
             FROM cours c
             JOIN discipline d ON c.idd = d.idd
             WHERE c.idl = $1
             ORDER BY c.jour, c.heure_debut",
            array($idl)
        );
        if ($resCoursLieu) {
            while ($cLieu = pg_fetch_array($resCoursLieu)) {
                $coursAssocies[] = $cLieu;
            }
        }

        echo "<tr>";
        echo "<td>" . htmlspecialchars($ligne["nom"]) . "</td>";
        echo "<td>" . htmlspecialchars($ligne["adresse"]) . "</td>";
        echo "<td>" . (int)$ligne["capacite"] . "</td>";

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
        echo "<a href=\"lieu.php?modifier=" . htmlspecialchars($idl) . "\">Modifier</a> ";
        echo "<form method=\"post\" action=\"lieu.php\" onsubmit=\"return confirm('Voulez-vous vraiment supprimer ce lieu ?');\">";
        echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_lieu\">";
        echo "<input type=\"hidden\" name=\"idl\" value=\"" . htmlspecialchars($idl) . "\">";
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