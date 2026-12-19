<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$ida = "";
if (isset($_GET["ida"])) {
    $ida = $_GET["ida"];
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// Inscrire l'adherent a un cours selectionne
if (isset($_POST["action"]) && $_POST["action"] == "inscrire_cours") {
    $idaInscr = "";
    $idcInscr = "";

    if (isset($_POST["ida"])) {
        $idaInscr = $_POST["ida"];
    }
    if (isset($_POST["idc"])) {
        $idcInscr = $_POST["idc"];
    }

    if ($idaInscr != "" && $idcInscr != "") {
        $sqlInscr = "INSERT INTO inscriptioncours (ida, idc) VALUES ($1, $2)";
        $resInscr = pg_query_params($connexion, $sqlInscr, array($idaInscr, $idcInscr));

        if (!$resInscr) {
            $_SESSION['reponse'] = "Erreur : l'adherent est peut-etre deja inscrit à ce cours.";
        } else {
            $_SESSION['reponse'] = "Adherent inscrit au cours.";
        }

        header("Location: liste_cours.php?ida=" . $idaInscr);
        exit;
    }
}

// Ajouter un nouveau cours (mode liste globale)
if (isset($_POST["action"]) && $_POST["action"] == "ajouter_cours") {
    $idd = trim($_POST["idd"] ?? '');
    $niveau = trim($_POST["niveau"] ?? 'Debutant');
    $jour = trim($_POST["jour"] ?? '');
    $heureDebut = trim($_POST["heure_debut"] ?? '');
    $heureFin = trim($_POST["heure_fin"] ?? '');
    $idl = trim($_POST["idl"] ?? '');
    $idi = trim($_POST["idi"] ?? '');

    if ($idd != "" && $jour != "" && $heureDebut != "" && $heureFin != "" && $idl != "" && $idi != "") {
        $sqlAjoutCours = "INSERT INTO cours (niveau, jour, heure_debut, heure_fin, idd, idi, idl)
                          VALUES ($1, $2, $3, $4, $5, $6, $7)";
        $resAjoutCours = pg_query_params(
            $connexion,
            $sqlAjoutCours,
            array($niveau, $jour, $heureDebut, $heureFin, $idd, $idi, $idl)
        );

        if (!$resAjoutCours) {
            $_SESSION['reponse'] = "Erreur SQL lors de l'ajout du cours (verifie que l'heure de fin > heure de debut).";
            header("Location: liste_cours.php?ajouter=1");
            exit;
        } else {
            $_SESSION['reponse'] = "Nouveau cours ajoute avec succes.";
            header("Location: liste_cours.php");
            exit;
        }
    } else {
        $_SESSION['reponse'] = "Veuillez remplir tous les champs du cours.";
        header("Location: liste_cours.php?ajouter=1");
        exit;
    }
}

// Recuperer les informations de l'adherent si un ida est fourni
$adherent = false;
if ($ida != "") {
    $resAdherent = pg_query_params($connexion, "SELECT ida, nom, prenom FROM adherent WHERE ida = $1", array($ida));
    if ($resAdherent) {
        $adherent = pg_fetch_array($resAdherent);
    }
}

//Si on veut ajouter un cours
$coursAajouter = false;
if (!$adherent && isset($_GET["ajouter"])) {
    $coursAajouter = true;
    $resDisciplines = pg_query($connexion, "SELECT idd, nom FROM discipline ORDER BY nom");
    $resIntervenants = pg_query($connexion, "SELECT idi, nom, prenom FROM intervenant ORDER BY nom");
    $resLieux = pg_query($connexion, "SELECT idl, nom FROM lieu ORDER BY nom");
}

// Supprimer un cours
if (!$adherent && isset($_POST["action"]) && $_POST["action"] == "supprimer_cours") {
    $idcSuppr = $_POST["idc"] ?? '';

    if ($idcSuppr != "") {
        $sqlSupprCours = "DELETE FROM cours WHERE idc = $1";
        $resSupprCours = pg_query_params($connexion, $sqlSupprCours, array($idcSuppr));

        if (!$resSupprCours) {
            $_SESSION['reponse'] = "Erreur SQL lors de la suppression du cours.";
        } else {
            $_SESSION['reponse'] = "Cours supprime.";
        }

        header("Location: liste_cours.php");
        exit;
    }
}

// Recuperer tous les cours disponibles
$sqlTousCours = "SELECT c.idc, d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin,
                        l.nom AS lieu, i.nom AS intervenant_nom, i.prenom AS intervenant_prenom
                 FROM cours c
                 JOIN discipline d ON c.idd = d.idd
                 JOIN lieu l ON c.idl = l.idl
                 JOIN intervenant i ON c.idi = i.idi
                 ORDER BY c.jour, c.heure_debut";
$resTousCours = pg_query($connexion, $sqlTousCours);
?>
<html>
<head>
<link rel="stylesheet" href="../style.css">
<title>Asso Sport - Liste des cours</title>
</head>
<body>
<?php
// AFFICHER CA SI ON VEUT AJOUTER UN COURS (uniquement en mode liste globale)
if ($coursAajouter) { ?>
<h2>Ajouter un nouveau cours</h2>
<form method="post" action="liste_cours.php">
<input type="hidden" name="action" value="ajouter_cours">
<table border=0>
<tr>
<td>Discipline</td>
<td>
    <select name="idd" required>
        <option value="">Choisir une discipline</option>
        <?php
        if ($resDisciplines) {
            while ($d = pg_fetch_array($resDisciplines)) {
                echo "<option value=\"" . $d["idd"] . "\">" . htmlspecialchars($d["nom"]) . "</option>";
            }
        }
        ?>
    </select>
</td>
</tr>
<tr>
<td>Niveau</td>
<td>
    <select name="niveau" required>
        <option value="Debutant">Debutant</option>
        <option value="Moyen">Moyen</option>
        <option value="Expert">Expert</option>
    </select>
</td>
</tr>
<tr>
<td>Jour</td>
<td>
    <select name="jour" required>
        <option value="1">1 - Lundi</option>
        <option value="2">2 - Mardi</option>
        <option value="3">3 - Mercredi</option>
        <option value="4">4 - Jeudi</option>
        <option value="5">5 - Vendredi</option>
        <option value="6">6 - Samedi</option>
        <option value="7">7 - Dimanche</option>
    </select>
</td>
</tr>
<tr>
<td>Heure debut</td>
<td><input type="time" name="heure_debut" required></td>
</tr>
<tr>
<td>Heure fin</td>
<td><input type="time" name="heure_fin" required></td>
</tr>
<tr>
<td>Lieu</td>
<td>
    <select name="idl" required>
        <option value="">Choisir un lieu</option>
        <?php
        if ($resLieux) {
            while ($l = pg_fetch_array($resLieux)) {
                echo "<option value=\"" . $l["idl"] . "\">" . htmlspecialchars($l["nom"]) . "</option>";
            }
        }
        ?>
    </select>
</td>
</tr>
<tr>
<td>Intervenant</td>
<td>
    <select name="idi" required>
        <option value="">Choisir un intervenant</option>
        <?php
        if ($resIntervenants) {
            while ($i = pg_fetch_array($resIntervenants)) {
                echo "<option value=\"" . $i["idi"] . "\">" . htmlspecialchars($i["prenom"] . " " . $i["nom"]) . "</option>";
            }
        }
        ?>
    </select>
</td>
</tr>
<tr>
<td colspan=2>
    <input type="submit" value="Enregistrer le cours">
    <a href="liste_cours.php">Annuler</a>
</td>
</tr>
</table>
</form>
<?php } ?>
<h1>Liste de tous les cours</h1>
<p>
    <?php if ($ida != ""): ?>
        <a href="cours.php?ida=<?= htmlspecialchars($ida) ?>">Retour aux cours de l'adherent</a> |
    <?php endif; ?>
    <a href="adherents.php">Retour aux adherents</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse != ""): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if ($adherent): ?>
    <p>Adherent concerne : <strong><?= htmlspecialchars($adherent["prenom"]) ?> <?= htmlspecialchars($adherent["nom"]) ?></strong> </p>
<?php endif; ?>





<?php
if ($resTousCours) {
    if (pg_num_rows($resTousCours) == 0) {
        echo "<p>Aucun cours disponible pour le moment.</p>";
    } else {
        echo "<table border=1>";
        echo "<tr>";
        //echo "<th>ID Cours</th>";
        echo "<th>Discipline</th>";
        echo "<th>Niveau</th>";
        echo "<th>Jour (1-7)</th>";
        echo "<th>Heure debut</th>";
        echo "<th>Heure fin</th>";
        echo "<th>Lieu</th>";
        echo "<th>Intervenant</th>";
        if ($adherent) {
            echo "<th>Action</th>";
        } else {
            echo "<th>Seance</th>";
            echo "<th>Suppression</th>";
        }
        echo "</tr>";

        while ($cours = pg_fetch_array($resTousCours)) {
            $idc = $cours["idc"];
            $discipline = $cours["discipline"];
            $niveau = $cours["niveau"];
            $jour = $cours["jour"];
            $heureDebut = $cours["heure_debut"];
            $heureFin = $cours["heure_fin"];
            $lieu = $cours["lieu"];
            $intervenant = $cours["intervenant_prenom"] . " " . $cours["intervenant_nom"];

            echo "<tr>";
            //echo "<td>$idc</td>";
            echo "<td>$discipline</td>";
            echo "<td>$niveau</td>";
            echo "<td>$jour</td>";
            echo "<td>$heureDebut</td>";
            echo "<td>$heureFin</td>";
            echo "<td>$lieu</td>";
            echo "<td>$intervenant</td>";

            if ($adherent) {
                echo "<td>";
                echo "<form method=\"post\" action=\"liste_cours.php?ida=$ida\">";
                echo "<input type=\"hidden\" name=\"action\" value=\"inscrire_cours\">";
                echo "<input type=\"hidden\" name=\"ida\" value=\"$ida\">";
                echo "<input type=\"hidden\" name=\"idc\" value=\"$idc\">";
                echo "<input type=\"submit\" value=\"Inscrire\">";
                echo "</form>";
                echo "</td>";
            } else {
                echo "<td><a href=\"seance.php?idc=" . $idc . "\">Voir les seances</a></td>";  
                echo "<td>";
                echo "<form method=\"post\" action=\"liste_cours.php\" onsubmit=\"return confirm('Voulez-vous vraiment supprimer ce cours ?');\">";
                echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_cours\">";
                echo "<input type=\"hidden\" name=\"idc\" value=\"$idc\">";
                echo "<input type=\"submit\" value=\"Supprimer\">";
                echo "</form>";
                echo "</td>";
            }

            echo "</tr>";
        }

        echo "</table>";
        echo "<p><strong>Legende des jours :</strong> 1 - Lundi, 2 - Mardi, 3 - Mercredi, 4 - Jeudi, 5 - Vendredi, 6 - Samedi, 7 - Dimanche</p>";
        if (!$adherent && !$coursAajouter) {
        echo "<p><a href=\"liste_cours.php?ajouter=1\"><button type=\"button\">Ajouter un nouveau cours</button></a></p>";
    }
    }
} else {
    echo "<p>Erreur SQL lors du chargement des cours.</p>";
}

pg_close($connexion);
?>
</body>
</html>