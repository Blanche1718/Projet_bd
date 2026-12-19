<?php
require_once __DIR__ . '/../config/connexion_bd.php';

$dateDebut = $_GET['date_debut'] ?? '';
$dateFin = $_GET['date_fin'] ?? '';

$statistiquesCours = false;
$statistiquesCompetitions = false;
$message = '';

if ($dateDebut === '' || $dateFin === '') {
    $message = "Choisis une date de début et une date de fin.";
} elseif ($dateDebut > $dateFin) {
    $message = "La date de début doit être antérieure à la date de fin.";
} else {
    // Nombre de séances effectuées et moyenne des présents pour chaque cours.
    $statistiquesCours = pg_query_params(
        $connexion,
        "SELECT p.idc,
                p.discipline,
                p.niveau,
                (
                    SELECT COUNT(*)
                    FROM inscriptioncours AS ic
                    WHERE ic.idc = p.idc
                ) AS nombre_inscrits,
                COUNT(*) AS nombre_seances,
                ROUND(AVG(p.nombre_presents), 2) AS moyenne_presents
        FROM (
            SELECT c.idc,
                    d.nom AS discipline,
                    c.niveau,
                    s.ids,
                    COUNT(pr.ida) AS nombre_presents
            FROM cours AS c
            JOIN discipline AS d ON d.idd = c.idd
            JOIN seance AS s ON s.idc = c.idc
            LEFT JOIN presence AS pr ON pr.ids = s.ids
            WHERE s.date BETWEEN $1 AND $2
            AND s.statut = 'Effectuee'
            GROUP BY c.idc, d.nom, c.niveau, s.ids
        ) AS p
        GROUP BY p.idc, p.discipline, p.niveau
        ORDER BY moyenne_presents DESC",
        [$dateDebut, $dateFin]
    );

    // Nombre d'adhérents inscrits et comparaison des scores par compétition.
    $statistiquesCompetitions = pg_query_params(
        $connexion,
        "SELECT c.idcompet, c.nom, c.date, c.max_score,
                COUNT(pc.ida) AS nombre_inscrits,
                MAX(pc.score) AS meilleur_score_club,
                c.max_score - MAX(pc.score) AS ecart_score,
                CASE
                    WHEN c.max_score > 0 AND MAX(pc.score) IS NOT NULL
                    THEN ROUND(MAX(pc.score)::numeric / c.max_score * 100, 2)
                    ELSE NULL
                END AS pourcentage_score
         FROM competition AS c
         LEFT JOIN participationcompetition AS pc
             ON pc.idcompet = c.idcompet
         WHERE c.date BETWEEN $1 AND $2
         GROUP BY c.idcompet, c.nom, c.date, c.max_score
         ORDER BY nombre_inscrits DESC",
        [$dateDebut, $dateFin]
    );

    if ($statistiquesCours === false || $statistiquesCompetitions === false) {
        $message = "Erreur lors de la récupération des statistiques.";
    }
}
?>
<link rel="stylesheet" href="../style.css">
<p><a href="../index.php">Retour à l'accueil</a></p>
<h1>Statistiques du club</h1>

<form method="get" action="statistiques.php">
    <label for="date_debut">Du :</label>
    <input type="date" id="date_debut" name="date_debut"
           value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>"
           required>

    <label for="date_fin">Au :</label>
    <input type="date" id="date_fin" name="date_fin"
           value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>"
           required>

    <button type="submit">Afficher les statistiques</button>
</form>

<?php if ($message !== ''): ?>
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($statistiquesCours !== false && $statistiquesCompetitions !== false): ?>

    <h2>Fréquentation des cours</h2>

    <?php if (pg_num_rows($statistiquesCours) === 0): ?>
        <p>Aucune séance effectuée pendant cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr>
                <th>Discipline</th>
                <th>Niveau</th>
                <th>Nombres d'inscrits au cours</th>
                <th>Nombre de séances effectuées</th>
                <th>Moyenne de présents par séance</th>
            </tr>

            <?php while ($cours = pg_fetch_array($statistiquesCours)): ?>
                <tr>
                    <td><?= htmlspecialchars($cours['discipline'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($cours['niveau'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $cours['nombre_inscrits'] ?></td>
                    <td><?= (int) $cours['nombre_seances'] ?></td>
                    <td><?= htmlspecialchars($cours['moyenne_presents'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h2>Participation et scores aux compétitions</h2>

    <?php if (pg_num_rows($statistiquesCompetitions) === 0): ?>
        <p>Aucune compétition pendant cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr>
                <th>Compétition</th>
                <th>Date</th>
                <th>Inscrits du club</th>
                <th>Meilleur score général</th>
                <th>Meilleur score du club</th>
                <th>Écart</th>
                <th>Part du meilleur score général</th>
            </tr>

            <?php while ($competition = pg_fetch_array($statistiquesCompetitions)): ?>
                <tr>
                    <td><?= htmlspecialchars($competition['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $competition['nombre_inscrits'] ?></td>

                    <td>
                        <?= $competition['max_score'] !== null
                            ? htmlspecialchars($competition['max_score'], ENT_QUOTES, 'UTF-8')
                            : 'Non renseigné' ?>
                    </td>

                    <td>
                        <?= $competition['meilleur_score_club'] !== null
                            ? htmlspecialchars($competition['meilleur_score_club'], ENT_QUOTES, 'UTF-8')
                            : 'Aucun score saisi' ?>
                    </td>

                    <td>
                        <?= $competition['ecart_score'] !== null
                            ? htmlspecialchars($competition['ecart_score'], ENT_QUOTES, 'UTF-8')
                            : '—' ?>
                    </td>

                    <td>
                        <?= $competition['pourcentage_score'] !== null
                            ? htmlspecialchars($competition['pourcentage_score'], ENT_QUOTES, 'UTF-8') . ' %'
                            : '—' ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

<?php endif; ?>