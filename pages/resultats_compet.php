<?php
session_start();

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

require_once __DIR__ . '/../config/connexion_bd.php';

// L'identifiant arrive par l'URL à l'ouverture, puis par POST à l'enregistrement.
$idCompetition = filter_var(
    $_POST['idcompet'] ?? $_GET['idcompet'] ?? '',
    FILTER_VALIDATE_INT
);

if ($idCompetition === false || $idCompetition <= 0) {
    die("Identifiant de compétition invalide.");
}

// Vérifier que la compétition existe et récupérer son nom.
$requeteCompetition = pg_query_params(
    $connexion,
    'SELECT idcompet, nom FROM competition WHERE idcompet = $1',
    [$idCompetition]
);

if ($requeteCompetition === false) {
    die("Erreur lors de la recherche de la compétition.");
}

$competition = pg_fetch_array($requeteCompetition);

if ($competition === false) {
    die("Cette compétition n'existe pas.");
}

// Récupérer les adhérents inscrits à cette compétition et leurs éventuels résultats.
$requeteParticipants = pg_query_params(
    $connexion,
    'SELECT a.ida, a.nom, a.prenom,
            pc.classement, pc.score, pc.temps
     FROM participationcompetition AS pc
     JOIN adherent AS a ON a.ida = pc.ida
     WHERE pc.idcompet = $1
     ORDER BY a.nom, a.prenom',
    [$idCompetition]
);

if ($requeteParticipants === false) {
    die("Erreur lors de la récupération des participants.");
}

// Enregistrer les résultats envoyés par le formulaire.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'enregistrer_resultats'
) {
    $classements = $_POST['classement'] ?? [];
    $scores = $_POST['score'] ?? [];
    $temps = $_POST['temps'] ?? [];

    if (
        !is_array($classements)
        || !is_array($scores)
        || !is_array($temps)
    ) {
        $reponse = "Les données reçues ne sont pas valides.";
    } else {
        $erreur = false;

        // On ne traite que les adhérents effectivement inscrits à cette compétition.
        while ($participant = pg_fetch_array($requeteParticipants)) {
            $idAdherent = (int) $participant['ida'];

            $classement = trim($classements[$idAdherent] ?? '');
            $score = trim($scores[$idAdherent] ?? '');
            $tempsParticipant = trim($temps[$idAdherent] ?? '');

            // Vérifier que le classement, s'il est renseigné, est un entier positif.
            if ($classement !== '') {
                $classementVerifie = filter_var($classement, FILTER_VALIDATE_INT);

                if ($classementVerifie === false || $classementVerifie <= 0) {
                    $erreur = true;
                    break;
                }
            }

            // Vérifier que le score, s'il est renseigné, est un entier positif ou nul.
            if ($score !== '') {
                $scoreVerifie = filter_var($score, FILTER_VALIDATE_INT);

                if ($scoreVerifie === false || $scoreVerifie < 0) {
                    $erreur = true;
                    break;
                }
            }

            $miseAJour = pg_query_params(
                $connexion,
                "UPDATE participationcompetition
                 SET classement = NULLIF($1, '')::integer,
                     score = NULLIF($2, '')::integer,
                     temps = NULLIF($3, '')::interval
                 WHERE ida = $4 AND idcompet = $5",
                [
                    $classement,
                    $score,
                    $tempsParticipant,
                    $idAdherent,
                    $idCompetition
                ]
            );

            if ($miseAJour === false) {
                $erreur = true;
                break;
            }
        }

        if ($erreur) {
            $reponse = "Erreur : vérifie les valeurs saisies. Le classement doit être positif et le score positif ou nul.";
        } else {
            $_SESSION['reponse'] = "Résultats enregistrés.";
            header('Location: resultats_compet.php?idcompet=' . $idCompetition);
            exit;
        }
    }

    // Après la boucle d'enregistrement, relancer la requête pour réafficher les participants.
    $requeteParticipants = pg_query_params(
        $connexion,
        'SELECT a.ida, a.nom, a.prenom,
                pc.classement, pc.score, pc.temps
         FROM participationcompetition AS pc
         JOIN adherent AS a ON a.ida = pc.ida
         WHERE pc.idcompet = $1
         ORDER BY a.nom, a.prenom',
        [$idCompetition]
    );
}
?>
<link rel="stylesheet" href="../style.css">
<p><a href="competition.php">Retour aux compétitions</a></p>

<?php if ($reponse !== ''): ?>
    <p><?= htmlspecialchars($reponse, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<h2>Résultats de la compétition : <?= htmlspecialchars($competition['nom'], ENT_QUOTES, 'UTF-8') ?></h2>

<?php if (pg_num_rows($requeteParticipants) === 0): ?>
    <p>Aucun adhérent n'est inscrit à cette compétition.</p>
<?php else: ?>
    <form method="post" action="resultats_compet.php">
        <input type="hidden" name="action" value="enregistrer_resultats">
        <input type="hidden" name="idcompet" value="<?= (int) $idCompetition ?>">

        <table border="1">
            <tr>
                <th>Adhérent</th>
                <th>Classement</th>
                <th>Score</th>
                <th>Temps</th>
            </tr>

            <?php while ($participant = pg_fetch_array($requeteParticipants)): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($participant['nom'], ENT_QUOTES, 'UTF-8') ?>
                        <?= htmlspecialchars($participant['prenom'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <input type="number"
                               name="classement[<?= (int) $participant['ida'] ?>]"
                               min="1"
                               value="<?= htmlspecialchars((string) ($participant['classement'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </td>

                    <td>
                        <input type="number"
                               name="score[<?= (int) $participant['ida'] ?>]"
                               min="0"
                               value="<?= htmlspecialchars((string) ($participant['score'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </td>

                    <td>
                        <input type="text"
                               name="temps[<?= (int) $participant['ida'] ?>]"
                               placeholder="ex. 00:42:15"
                               value="<?= htmlspecialchars((string) ($participant['temps'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>

        <button type="submit">Enregistrer les résultats</button>
    </form>
<?php endif; ?>