
<?php
/*
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$sqlStats = "SELECT
                c.idc,
                d.nom AS discipline,
                c.niveau,
                c.jour,
                c.heure_debut,
                c.heure_fin,
                l.nom AS lieu,
                i.nom AS intervenant_nom,
                i.prenom AS intervenant_prenom,
                (
                    SELECT COUNT(*)
                    FROM inscriptioncours ic
                    WHERE ic.idc = c.idc
                ) AS nb_participants,
                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT s.ids
                        FROM seance s
                        WHERE s.idc = c.idc
                          AND s.statut = 'Effectuee'
                        ORDER BY s.date DESC, s.ids DESC
                        LIMIT 5
                    ) dernieres_seances_count
                ) AS nb_seances_5,
                (
                    SELECT ROUND(AVG(nb_presents), 1)
                    FROM (
                        SELECT COUNT(p.ida) AS nb_presents
                        FROM seance s
                        LEFT JOIN presence p ON p.ids = s.ids
                        WHERE s.idc = c.idc
                          AND s.statut = 'Effectuee'
                        GROUP BY s.ids, s.date
                        ORDER BY s.date DESC, s.ids DESC
                        LIMIT 5
                    ) dernieres_seances
                ) AS moyenne_presents_5
            FROM cours c
            JOIN discipline d ON c.idd = d.idd
            JOIN lieu l ON c.idl = l.idl
            JOIN intervenant i ON c.idi = i.idi
            ORDER BY c.jour, c.heure_debut";

$resStats = pg_query($connexion, $sqlStats);
?>
<html>
<head>
<title>Asso Sport - Statistiques des cours</title>
</head>
<body>
<h1>Statistiques des cours</h1>
<p>
    <a href="liste_cours.php">Retour a la liste des cours</a> |
    <a href="adherents.php">Retour aux adherents</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php
if (!$resStats) {
    echo "<p>Erreur SQL lors du chargement des statistiques.</p>";
} elseif (pg_num_rows($resStats) == 0) {
    echo "<p>Aucun cours disponible.</p>";
} else {
    echo "<table border=1>";
    echo "<tr>";
    echo "<th>Discipline</th>";
    echo "<th>Niveau</th>";
    echo "<th>Jour (1-7)</th>";
    echo "<th>Horaire</th>";
    echo "<th>Lieu</th>";
    echo "<th>Intervenant</th>";
    echo "<th>Participants</th>";
    echo "<th>Moyenne presents / seance (5 dernieres effectuees)</th>";
    echo "</tr>";

    while ($row = pg_fetch_array($resStats)) {
        $discipline = htmlspecialchars($row["discipline"]);
        $niveau = htmlspecialchars($row["niveau"]);
        $jour = htmlspecialchars($row["jour"]);
        $horaire = htmlspecialchars($row["heure_debut"] . " - " . $row["heure_fin"]);
        $lieu = htmlspecialchars($row["lieu"]);
        $intervenant = htmlspecialchars($row["intervenant_prenom"] . " " . $row["intervenant_nom"]);
        $nbParticipants = (int)$row["nb_participants"];
        $nbSeances5 = (int)$row["nb_seances_5"];

        if ($row["moyenne_presents_5"] === null || $nbSeances5 === 0) {
            $moyenneTxt = "Aucune seance effectuee";
        } else {
            $moyenneTxt = htmlspecialchars($row["moyenne_presents_5"]) . " presents/seance (" . $nbSeances5 . " seance(s))";
        }

        echo "<tr>";
        echo "<td>$discipline</td>";
        echo "<td>$niveau</td>";
        echo "<td>$jour</td>";
        echo "<td>$horaire</td>";
        echo "<td>$lieu</td>";
        echo "<td>$intervenant</td>";
        echo "<td>$nbParticipants</td>";
        echo "<td>$moyenneTxt</td>";
        echo "</tr>";
    }

    echo "</table>";
}

pg_close($connexion);
*/
?>
</body>
</html>
