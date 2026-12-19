<?php
require_once __DIR__ . '/config/connexion_bd.php';

// Récupérer les séances de cours avec leurs informations.
$requetCours = "
    SELECT s.date,
           d.nom AS discipline,
           c.niveau,
           c.heure_debut,
           c.heure_fin,
           l.nom AS lieu,
           i.prenom || ' ' || i.nom AS intervenant,
           s.statut
    FROM seance AS s
    JOIN cours AS c ON c.idc = s.idc
    JOIN discipline AS d ON d.idd = c.idd
    JOIN lieu AS l ON l.idl = c.idl
    JOIN intervenant AS i ON i.idi = c.idi
    ORDER BY s.date, c.heure_debut
";
$resultatCours = pg_query($connexion, $requetCours);

// Récupérer les compétitions avec leur type.
$requetCompetitions = "
    SELECT co.date,
           co.nom,
           co.lieu,
           tc.libelle AS type_competition
    FROM competition AS co
    JOIN typecompetition AS tc
        ON tc.idtypecompet = co.idtypecompet
    ORDER BY co.date
";
$resultatCompetitions = pg_query($connexion, $requetCompetitions);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Asso Sport - Accueil</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Asso Sport</h1>

    <p>
        <a href="pages/discipline.php">Voir les disciplines</a> |
        <!-- <a href="/index.php">Accueil</a> | -->
        <a href="pages/adherents.php">Gestion des adhérents</a> |
        <a href="pages/intervenants.php">Gestion des intervenants</a> |
        <a href="pages/liste_cours.php">Gestion des cours</a> |
        <a href="pages/lieu.php">Gestion des lieux</a> |
        <a href="pages/competition.php">Gestion des compétitions</a> |
        <a href="pages/statistiques.php">Voir les statistiques du club</a> |
        
    </p>

    <h2>Planning des cours</h2>

    <?php if ($resultatCours === false): ?>
        <p>Erreur lors de la récupération du planning des cours.</p>

    <?php elseif (pg_num_rows($resultatCours) === 0): ?>
        <p>Aucun cours planifié.</p>

    <?php else: ?>
        <table border="1">
            <tr>
                <th>Date</th>
                <th>Discipline</th>
                <th>Niveau</th>
                <th>Horaires</th>
                <th>Lieu</th>
                <th>Intervenant</th>
                <th>Statut</th>
            </tr>

            <?php while ($cours = pg_fetch_array($resultatCours)): ?>
                <tr>
                    <td><?= htmlspecialchars($cours['date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($cours['discipline'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($cours['niveau'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?= htmlspecialchars($cours['heure_debut'], ENT_QUOTES, 'UTF-8') ?>
                        à
                        <?= htmlspecialchars($cours['heure_fin'], ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td><?= htmlspecialchars($cours['lieu'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($cours['intervenant'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($cours['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>


    <h2>Planning des compétitions</h2>

    <?php if ($resultatCompetitions === false): ?>
        <p>Erreur lors de la récupération du planning des compétitions.</p>

    <?php elseif (pg_num_rows($resultatCompetitions) === 0): ?>
        <p>Aucune compétition planifiée.</p>

    <?php else: ?>
        <table border="1">
            <tr>
                <th>Date</th>
                <th>Compétition</th>
                <th>Type</th>
                <th>Lieu</th>
            </tr>

            <?php while ($competition = pg_fetch_array($resultatCompetitions)): ?>
                <tr>
                    <td><?= htmlspecialchars($competition['date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['type_competition'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['lieu'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <?php pg_close($connexion); ?>
</body>
</html>