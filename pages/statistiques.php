<?php
require_once __DIR__ . '/../config/connexion_bd.php';

$dateDebut = $_GET['date_debut'] ?? '';
$dateFin = $_GET['date_fin'] ?? '';
$idAdherent = filter_var($_GET['ida'] ?? '', FILTER_VALIDATE_INT);
$idCompetition = filter_var($_GET['idcompet'] ?? '', FILTER_VALIDATE_INT);

$message = '';
$statistiquesCours = false;
$participantsParActivite = false;
$moyenneCoursAdherent = false;
$coursReguliers = false;
$statistiquesCompetitions = false;
$moyenneCompetitionsAdherent = false;
$moyenneParType = false;
$seancesAdherent = false;
$competitionsAdherent = false;
$participantsCompetition = false;

// Les listes servent à proposer un adhérent et une compétition dans les filtres.
$listeAdherents = pg_query($connexion, "SELECT ida, nom, prenom FROM adherent ORDER BY nom, prenom");
$listeCompetitions = pg_query($connexion, "SELECT idcompet, nom, date FROM competition ORDER BY date DESC, nom");

if ($dateDebut === '' || $dateFin === '') {
    $message = "Choisis une date de début et une date de fin.";
} elseif ($dateDebut > $dateFin) {
    $message = "La date de début doit être antérieure ou égale à la date de fin.";
} else {
    // Fréquentation de chaque cours : inscrits actuels, séances effectuées et moyenne de présents.
    $statistiquesCours = pg_query_params(
        $connexion,
        "SELECT p.idc, p.discipline, p.niveau,
                (SELECT COUNT(*) FROM inscriptioncours AS ic WHERE ic.idc = p.idc) AS nombre_inscrits,
                COUNT(*) AS nombre_seances,
                ROUND(AVG(p.nombre_presents), 2) AS moyenne_presents
         FROM (
             SELECT c.idc, d.nom AS discipline, c.niveau, s.ids,
                    COUNT(pr.ida) AS nombre_presents
             FROM cours AS c
             JOIN discipline AS d ON d.idd = c.idd
             JOIN seance AS s ON s.idc = c.idc
             LEFT JOIN presence AS pr ON pr.ids = s.ids
             WHERE s.date BETWEEN $1 AND $2 AND s.statut = 'Effectuee'
             GROUP BY c.idc, d.nom, c.niveau, s.ids
         ) AS p
         GROUP BY p.idc, p.discipline, p.niveau
         ORDER BY moyenne_presents DESC, p.discipline, p.niveau",
        [$dateDebut, $dateFin]
    );

    // Nombre d'adhérents différents présents à au moins une séance de chaque discipline.
    $participantsParActivite = pg_query_params(
        $connexion,
        "SELECT d.nom AS discipline, COUNT(DISTINCT pr.ida) AS nombre_participants
         FROM discipline AS d
         JOIN cours AS c ON c.idd = d.idd
         JOIN seance AS s ON s.idc = c.idc
         LEFT JOIN presence AS pr ON pr.ids = s.ids
         WHERE s.date BETWEEN $1 AND $2 AND s.statut = 'Effectuee'
         GROUP BY d.idd, d.nom
         ORDER BY nombre_participants DESC, d.nom",
        [$dateDebut, $dateFin]
    );

    // Moyenne des cours auxquels les adhérents se sont inscrits pendant la période.
    $moyenneCoursAdherent = pg_query_params(
        $connexion,
        "SELECT COUNT(*) AS nombre_inscriptions,
                COUNT(DISTINCT ida) AS nombre_adherents,
                ROUND(COUNT(*)::numeric / NULLIF(COUNT(DISTINCT ida), 0), 2) AS moyenne_cours
         FROM inscriptioncours
         WHERE date_inscription BETWEEN $1 AND $2",
        [$dateDebut, $dateFin]
    );

    // Un adhérent est régulier s'il a été présent à au moins deux séances sur trois.
    $coursReguliers = pg_query_params(
        $connexion,
        "SELECT d.nom AS discipline, c.niveau, a.nom, a.prenom,
                COUNT(DISTINCT s.ids) AS nombre_seances,
                COUNT(DISTINCT pr.ids) AS nombre_presences
         FROM inscriptioncours AS ic
         JOIN adherent AS a ON a.ida = ic.ida
         JOIN cours AS c ON c.idc = ic.idc
         JOIN discipline AS d ON d.idd = c.idd
         JOIN seance AS s ON s.idc = c.idc AND s.date >= ic.date_inscription
         LEFT JOIN presence AS pr ON pr.ids = s.ids AND pr.ida = a.ida
         WHERE s.date BETWEEN $1 AND $2 AND s.statut = 'Effectuee'
         GROUP BY d.nom, c.niveau, a.ida, a.nom, a.prenom, c.idc
         HAVING COUNT(DISTINCT pr.ids) * 3 >= COUNT(DISTINCT s.ids) * 2
         ORDER BY d.nom, c.niveau, a.nom, a.prenom",
        [$dateDebut, $dateFin]
    );

    // Pour chaque compétition, nombre d'inscrits et comparaison des scores.
    $statistiquesCompetitions = pg_query_params(
        $connexion,
        "SELECT c.idcompet, c.nom, c.date, c.lieu, c.max_score, t.libelle,
                COUNT(pc.ida) AS nombre_inscrits,
                MAX(pc.score) AS meilleur_score_club,
                c.max_score - MAX(pc.score) AS ecart_score,
                CASE
                    WHEN c.max_score > 0 AND MAX(pc.score) IS NOT NULL
                    THEN ROUND(MAX(pc.score)::numeric / c.max_score * 100, 2)
                    ELSE NULL
                END AS pourcentage_score
         FROM competition AS c
         JOIN typecompetition AS t ON t.idtypecompet = c.idtypecompet
         LEFT JOIN participationcompetition AS pc ON pc.idcompet = c.idcompet
         WHERE c.date BETWEEN $1 AND $2
         GROUP BY c.idcompet, c.nom, c.date, c.lieu, c.max_score, t.libelle
         ORDER BY nombre_inscrits DESC, c.date",
        [$dateDebut, $dateFin]
    );

    // Moyenne du nombre de compétitions auxquelles les adhérents ont participé pendant la période.
    $moyenneCompetitionsAdherent = pg_query_params(
        $connexion,
        "SELECT COUNT(*) AS nombre_participations,
                COUNT(DISTINCT pc.ida) AS nombre_adherents,
                ROUND(COUNT(*)::numeric / NULLIF(COUNT(DISTINCT pc.ida), 0), 2) AS moyenne_competitions
         FROM participationcompetition AS pc
         JOIN competition AS c ON c.idcompet = pc.idcompet
         WHERE c.date BETWEEN $1 AND $2",
        [$dateDebut, $dateFin]
    );

    // Moyenne d'adhérents inscrits par compétition, pour chaque type.
    $moyenneParType = pg_query_params(
        $connexion,
        "SELECT t.libelle,
                COUNT(DISTINCT c.idcompet) AS nombre_competitions,
                COUNT(pc.ida) AS nombre_inscriptions,
                ROUND(COUNT(pc.ida)::numeric / NULLIF(COUNT(DISTINCT c.idcompet), 0), 2) AS moyenne_inscrits
         FROM typecompetition AS t
         JOIN competition AS c ON c.idtypecompet = t.idtypecompet
         LEFT JOIN participationcompetition AS pc ON pc.idcompet = c.idcompet
         WHERE c.date BETWEEN $1 AND $2
         GROUP BY t.idtypecompet, t.libelle
         ORDER BY moyenne_inscrits DESC, t.libelle",
        [$dateDebut, $dateFin]
    );

    // Listes des entraînements et compétitions d'un adhérent choisi.
    if ($idAdherent !== false && $idAdherent > 0) {
        $seancesAdherent = pg_query_params(
            $connexion,
            "SELECT s.date, s.statut, d.nom AS discipline, c.niveau, c.heure_debut, c.heure_fin
             FROM presence AS p
             JOIN seance AS s ON s.ids = p.ids
             JOIN cours AS c ON c.idc = s.idc
             JOIN discipline AS d ON d.idd = c.idd
             WHERE p.ida = $1 AND s.date BETWEEN $2 AND $3
             ORDER BY s.date DESC",
            [$idAdherent, $dateDebut, $dateFin]
        );

        $competitionsAdherent = pg_query_params(
            $connexion,
            "SELECT c.nom, c.date, c.lieu, t.libelle, pc.classement, pc.score, pc.temps
             FROM participationcompetition AS pc
             JOIN competition AS c ON c.idcompet = pc.idcompet
             JOIN typecompetition AS t ON t.idtypecompet = c.idtypecompet
             WHERE pc.ida = $1 AND c.date BETWEEN $2 AND $3
             ORDER BY c.date DESC",
            [$idAdherent, $dateDebut, $dateFin]
        );
    }

    // Liste des participants inscrits à une compétition choisie.
    if ($idCompetition !== false && $idCompetition > 0) {
        $participantsCompetition = pg_query_params(
            $connexion,
            "SELECT a.nom, a.prenom, pc.classement, pc.score, pc.temps
             FROM participationcompetition AS pc
             JOIN adherent AS a ON a.ida = pc.ida
             JOIN competition AS c ON c.idcompet = pc.idcompet
             WHERE c.idcompet = $1 AND c.date BETWEEN $2 AND $3
             ORDER BY pc.classement NULLS LAST, a.nom, a.prenom",
            [$idCompetition, $dateDebut, $dateFin]
        );
    }

    $resultatsObligatoires = [
        $statistiquesCours, $participantsParActivite, $moyenneCoursAdherent,
        $coursReguliers, $statistiquesCompetitions, $moyenneCompetitionsAdherent,
        $moyenneParType
    ];
    foreach ($resultatsObligatoires as $resultat) {
        if ($resultat === false) {
            $message = "Erreur lors de la récupération des statistiques. Vérifiez les noms des tables et des colonnes.";
            break;
        }
    }
}
?>
<link rel="stylesheet" href="../style.css">
<p><a href="../index.php">Retour à l'accueil</a></p>
<h1>Statistiques du club</h1>

<form method="get" action="statistiques.php">
    <label for="date_debut">Du :</label>
    <input type="date" id="date_debut" name="date_debut"
           value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>" required>
    <label for="date_fin">Au :</label>
    <input type="date" id="date_fin" name="date_fin"
           value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>" required>
    <button type="submit">Afficher les statistiques</button>
</form>

<?php if ($message !== ''): ?>
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($statistiquesCours !== false): ?>
    <h2>Participation aux cours</h2>
    <h3>Fréquentation de chaque cours</h3>
    <?php if (pg_num_rows($statistiquesCours) === 0): ?>
        <p>Aucune séance effectuée pendant cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr><th>Discipline</th><th>Niveau</th><th>Inscrits au cours</th><th>Séances effectuées</th><th>Moyenne de présents par séance</th></tr>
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

    <h3>Nombre de participants par activité</h3>
    <?php if (pg_num_rows($participantsParActivite) === 0): ?>
        <p>Aucune activité avec des séances effectuées sur cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr><th>Discipline</th><th>Adhérents présents au moins une fois</th></tr>
            <?php while ($activite = pg_fetch_array($participantsParActivite)): ?>
                <tr><td><?= htmlspecialchars($activite['discipline'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $activite['nombre_participants'] ?></td></tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h3>Moyenne de cours suivis par adhérent</h3>
    <?php $moyenneCours = pg_fetch_array($moyenneCoursAdherent); ?>
    <p>
        <?= $moyenneCours['moyenne_cours'] !== null
            ? htmlspecialchars($moyenneCours['moyenne_cours'], ENT_QUOTES, 'UTF-8')
            : 'Aucune inscription de cours pendant cette période.' ?>
    </p>

    <h3>Adhérents réguliers (présents à au moins deux séances sur trois)</h3>
    <?php if (pg_num_rows($coursReguliers) === 0): ?>
        <p>Aucun adhérent ne remplit ce critère sur la période.</p>
    <?php else: ?>
        <table border="1">
            <tr><th>Adhérent</th><th>Discipline</th><th>Niveau</th><th>Séances effectuées</th><th>Présences</th></tr>
            <?php while ($regulier = pg_fetch_array($coursReguliers)): ?>
                <tr>
                    <td><?= htmlspecialchars($regulier['prenom'] . ' ' . $regulier['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($regulier['discipline'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($regulier['niveau'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $regulier['nombre_seances'] ?></td>
                    <td><?= (int) $regulier['nombre_presences'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h2>Bilan sportif des compétitions</h2>
    <h3>Participation et comparaison des scores</h3>
    <?php if (pg_num_rows($statistiquesCompetitions) === 0): ?>
        <p>Aucune compétition pendant cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr><th>Compétition</th><th>Date</th><th>Type</th><th>Inscrits du club</th><th>Meilleur score général</th><th>Meilleur score du club</th><th>Écart</th><th>Part du score général</th></tr>
            <?php while ($competition = pg_fetch_array($statistiquesCompetitions)): ?>
                <tr>
                    <td><?= htmlspecialchars($competition['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($competition['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $competition['nombre_inscrits'] ?></td>
                    <td><?= $competition['max_score'] !== null ? htmlspecialchars($competition['max_score'], ENT_QUOTES, 'UTF-8') : 'Non renseigné' ?></td>
                    <td><?= $competition['meilleur_score_club'] !== null ? htmlspecialchars($competition['meilleur_score_club'], ENT_QUOTES, 'UTF-8') : 'Aucun score saisi' ?></td>
                    <td><?= $competition['ecart_score'] !== null ? htmlspecialchars($competition['ecart_score'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                    <td><?= $competition['pourcentage_score'] !== null ? htmlspecialchars($competition['pourcentage_score'], ENT_QUOTES, 'UTF-8') . ' %' : '—' ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h3>Moyenne de compétitions par adhérent</h3>
    <?php $moyenneCompet = pg_fetch_array($moyenneCompetitionsAdherent); ?>
    <p>
        <?= $moyenneCompet['moyenne_competitions'] !== null
            ? htmlspecialchars($moyenneCompet['moyenne_competitions'], ENT_QUOTES, 'UTF-8')
            : 'Aucune participation à une compétition pendant cette période.' ?>
    </p>

    <h3>Moyenne d'adhérents inscrits par type de compétition</h3>
    <?php if (pg_num_rows($moyenneParType) === 0): ?>
        <p>Aucun type de compétition représenté pendant cette période.</p>
    <?php else: ?>
        <table border="1">
            <tr><th>Type de compétition</th><th>Compétitions</th><th>Inscriptions du club</th><th>Moyenne d'inscrits par compétition</th></tr>
            <?php while ($type = pg_fetch_array($moyenneParType)): ?>
                <tr>
                    <td><?= htmlspecialchars($type['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $type['nombre_competitions'] ?></td>
                    <td><?= (int) $type['nombre_inscriptions'] ?></td>
                    <td><?= htmlspecialchars($type['moyenne_inscrits'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h2>Listes de participations</h2>
    <form method="get" action="statistiques.php">
        <input type="hidden" name="date_debut" value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="date_fin" value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>">
        <label for="ida">Choisir un adhérent :</label>
        <select id="ida" name="ida" required>
            <option value="">Choisir un adhérent</option>
            <?php while ($adherent = pg_fetch_array($listeAdherents)): ?>
                <option value="<?= (int) $adherent['ida'] ?>" <?= $idAdherent !== false && (int) $idAdherent === (int) $adherent['ida'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($adherent['prenom'] . ' ' . $adherent['nom'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit">Afficher ses participations</button>
    </form>

    <?php if ($idAdherent !== false && $idAdherent > 0 && $seancesAdherent !== false && $competitionsAdherent !== false): ?>
        <h3>Séances auxquelles l'adhérent a participé</h3>
        <?php if (pg_num_rows($seancesAdherent) === 0): ?>
            <p>Aucune séance enregistrée pour cet adhérent sur la période.</p>
        <?php else: ?>
            <table border="1">
                <tr><th>Date</th><th>Discipline</th><th>Niveau</th><th>Horaires</th><th>Statut</th></tr>
                <?php while ($seance = pg_fetch_array($seancesAdherent)): ?>
                    <tr>
                        <td><?= htmlspecialchars($seance['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($seance['discipline'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($seance['niveau'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($seance['heure_debut'] . ' - ' . $seance['heure_fin'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($seance['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>

        <h3>Compétitions auxquelles l'adhérent a participé</h3>
        <?php if (pg_num_rows($competitionsAdherent) === 0): ?>
            <p>Aucune compétition enregistrée pour cet adhérent sur la période.</p>
        <?php else: ?>
            <table border="1">
                <tr><th>Compétition</th><th>Date</th><th>Type</th><th>Classement</th><th>Score</th><th>Temps</th></tr>
                <?php while ($participation = pg_fetch_array($competitionsAdherent)): ?>
                    <tr>
                        <td><?= htmlspecialchars($participation['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($participation['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($participation['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $participation['classement'] !== null ? htmlspecialchars($participation['classement'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= $participation['score'] !== null ? htmlspecialchars($participation['score'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= $participation['temps'] !== null ? htmlspecialchars($participation['temps'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <h3>Participants d'une compétition</h3>
    <form method="get" action="statistiques.php">
        <input type="hidden" name="date_debut" value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="date_fin" value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>">
        <label for="idcompet">Choisir une compétition :</label>
        <select id="idcompet" name="idcompet" required>
            <option value="">Choisir une compétition</option>
            <?php while ($comp = pg_fetch_array($listeCompetitions)): ?>
                <option value="<?= (int) $comp['idcompet'] ?>" <?= $idCompetition !== false && (int) $idCompetition === (int) $comp['idcompet'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($comp['nom'] . ' — ' . $comp['date'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit">Afficher les participants</button>
    </form>

    <?php if ($idCompetition !== false && $idCompetition > 0 && $participantsCompetition !== false): ?>
        <?php if (pg_num_rows($participantsCompetition) === 0): ?>
            <p>Aucun participant du club n'est inscrit à cette compétition pendant la période.</p>
        <?php else: ?>
            <table border="1">
                <tr><th>Adhérent</th><th>Classement</th><th>Score</th><th>Temps</th></tr>
                <?php while ($participant = pg_fetch_array($participantsCompetition)): ?>
                    <tr>
                        <td><?= htmlspecialchars($participant['prenom'] . ' ' . $participant['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $participant['classement'] !== null ? htmlspecialchars($participant['classement'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= $participant['score'] !== null ? htmlspecialchars($participant['score'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= $participant['temps'] !== null ? htmlspecialchars($participant['temps'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
