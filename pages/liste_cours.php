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
            $_SESSION['reponse'] = "Erreur SQL : l'adherent est peut-etre deja inscrit a ce cours.";
        } else {
            $_SESSION['reponse'] = "Adherent inscrit au cours.";
        }

        header("Location: liste_cours.php?ida=" . $idaInscr);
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
<title>Asso Sport - Liste des cours</title>
</head>
<body>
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
    <p>Adherent concerne : <strong><?= htmlspecialchars($adherent["prenom"]) ?> <?= htmlspecialchars($adherent["nom"]) ?></strong> (ID : <?= htmlspecialchars($adherent["ida"]) ?>)</p>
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
            }

            echo "</tr>";
        }

        echo "</table>";
    }
} else {
    echo "<p>Erreur SQL lors du chargement des cours.</p>";
}

pg_close($connexion);
?>
</body>
</html>