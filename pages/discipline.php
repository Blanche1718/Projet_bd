<?php
require_once __DIR__ . '/../config/connexion_bd.php';

$requete = "SELECT nom, description FROM discipline ORDER BY nom";
$resultat = pg_query($connexion, $requete);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Asso Sport - Disciplines</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>Disciplines du club</h1>

    <p><a href="../index.php">Retour à l'accueil</a></p>

    <?php if ($resultat === false): ?>
        <p>Erreur lors de la récupération des disciplines.</p>
    <?php elseif (pg_num_rows($resultat) === 0): ?>
        <p>Aucune discipline enregistrée.</p>
    <?php else: ?>
        <table border="1">
            <tr>
                <th>Discipline</th>
                <th>Description</th>
            </tr>

            <?php while ($discipline = pg_fetch_array($resultat)): ?>
                <tr>
                    <td><?= htmlspecialchars($discipline['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($discipline['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <?php pg_close($connexion); ?>
</body>
</html>