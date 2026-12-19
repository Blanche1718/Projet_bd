<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$ida = "";
if (isset($_GET["ida"])) {
    $ida = $_GET["ida"];
}

// Desinscrire l'adherent d'un cours
if (isset($_POST["action"]) && $_POST["action"] == "desinscrire_cours") {
    $idaDesinscr = "";
    $idcDesinscr = "";

    if (isset($_POST["ida"])) {
        $idaDesinscr = $_POST["ida"];
    }
    if (isset($_POST["idc"])) {
        $idcDesinscr = $_POST["idc"];
    }

    if ($idaDesinscr != "" && $idcDesinscr != "") {
        $sqlDesinscr = "DELETE FROM inscriptioncours WHERE ida = $1 AND idc = $2";
        $resDesinscr = pg_query_params($connexion, $sqlDesinscr, array($idaDesinscr, $idcDesinscr));

        if (!$resDesinscr) {
            $_SESSION['reponse'] = "Erreur SQL lors de la desinscription.";
        } else {
            $_SESSION['reponse'] = "Adherent desinscrit du cours.";
        }

        header("Location: cours.php?ida=" . $idaDesinscr);
        exit;
    }
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);
$adherent = false;
$resCours = false;

if ($ida != "") {
    // 1. Informations de l'adherent
    $sqlAdherent = "SELECT ida, nom, prenom, email FROM adherent WHERE ida = $1";
    $resAdherent = pg_query_params($connexion, $sqlAdherent, array($ida));
    if ($resAdherent) {
        $adherent = pg_fetch_array($resAdherent);
    }

    // 2. Cours auxquels l'adherent est inscrit
    $sqlCours = "SELECT c.idc, d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin,
                        l.nom AS lieu, i.nom AS intervenant_nom, i.prenom AS intervenant_prenom,
                        ic.date_inscription
                 FROM inscriptioncours ic
                 JOIN cours c ON ic.idc = c.idc
                 JOIN discipline d ON c.idd = d.idd
                 JOIN lieu l ON c.idl = l.idl
                 JOIN intervenant i ON c.idi = i.idi
                 WHERE ic.ida = $1
                 ORDER BY c.jour, c.heure_debut";
    $resCours = pg_query_params($connexion, $sqlCours, array($ida));
}
?>


<html>
<head>
<title>Asso Sport - Cours de l'adherent</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Cours de l'adherent</h1>
<p>
    <a href="adherents.php">Retour a la liste des adherents</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse != ""): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php
if ($ida == "") {
    echo "<p>Aucun adherent selectionne. Clique sur <strong>Voir plus</strong> dans la liste des adherents.</p>";
} elseif (!$adherent) {
    echo "<p>Adherent introuvable.</p>";
} else {
    echo "<h2>Adherent : " . htmlspecialchars($adherent["prenom"]) . " " . htmlspecialchars($adherent["nom"]) . "</h2>";

    if ($resCours) {
        if (pg_num_rows($resCours) == 0) {
            echo "<p>Cet adherent n'est inscrit a aucun cours.</p>";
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
            echo "<th>Date inscription</th>";
            echo "<th>Presence</th>";
            echo "<th>Action</th>";
            echo "</tr>";

            while ($cours = pg_fetch_array($resCours)) {
                $idc = $cours["idc"];
                $discipline = $cours["discipline"];
                $niveau = $cours["niveau"];
                $jour = $cours["jour"];
                $heureDebut = $cours["heure_debut"];
                $heureFin = $cours["heure_fin"];
                $lieu = $cours["lieu"];
                $intervenant = $cours["intervenant_prenom"] . " " . $cours["intervenant_nom"];
                $dateInscription = $cours["date_inscription"];

                echo "<tr>";
                //echo "<td>$idc</td>";
                echo "<td>$discipline</td>";
                echo "<td>$niveau</td>";
                echo "<td>$jour</td>";
                echo "<td>$heureDebut</td>";
                echo "<td>$heureFin</td>";
                echo "<td>$lieu</td>";
                echo "<td>$intervenant</td>";
                echo "<td>$dateInscription</td>";
                echo "<td><a href='presence_adherent.php?ida=$ida&idc=$idc'>Voir plus</a></td>";                echo "<td>";
                echo "<form method=\"post\" action=\"cours.php?ida=$ida\" onsubmit=\"return confirm('Voulez-vous vraiment desinscrire cet adherent de ce cours ?');\">";
                echo "<input type=\"hidden\" name=\"action\" value=\"desinscrire_cours\">";
                echo "<input type=\"hidden\" name=\"ida\" value=\"$ida\">";
                echo "<input type=\"hidden\" name=\"idc\" value=\"$idc\">";
                echo "<input type=\"submit\" value=\"Desinscrire\">";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }

            echo "</table>";
            echo "<p><strong>Legende des jours :</strong> 1 - Lundi, 2 - Mardi, 3 - Mercredi, 4 - Jeudi, 5 - Vendredi, 6 - Samedi, 7 - Dimanche</p>";
        }
    } else {
        echo "<p>Erreur SQL lors de la recuperation des cours.</p>";
    }
    echo "<p><a href=\"liste_cours.php?ida=$ida\"><button type=\"button\">S'inscrire à d'autres cours</button></a></p>";
}

pg_close($connexion);
?>
</body>
</html>