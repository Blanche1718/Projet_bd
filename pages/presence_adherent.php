<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$ida = $_GET["ida"] ?? "";
$idc = $_GET["idc"] ?? "";

// ENREGISTREMENT DES PRESENCES
if (isset($_POST["action"]) && $_POST["action"] == "enregistrer_presences") {
    $idaPost = $_POST["ida"] ?? "";
    $idcPost = $_POST["idc"] ?? "";
    $choix = $_POST["presence"] ?? array();

    if ($idaPost != "" && $idcPost != "" && is_array($choix)) {
        $ok = true;

        foreach ($choix as $ids => $etat) {
            if ($etat === "present") {
                $sqlInsert = "INSERT INTO presence (ida, ids)
                              VALUES ($1, $2)
                              ON CONFLICT (ida, ids) DO NOTHING";
                $res = pg_query_params($connexion, $sqlInsert, array($idaPost, $ids));
                if (!$res) {
                    $ok = false;
                }
            } elseif ($etat === "absent") {
                $sqlDelete = "DELETE FROM presence WHERE ida = $1 AND ids = $2";
                $res = pg_query_params($connexion, $sqlDelete, array($idaPost, $ids));
                if (!$res) {
                    $ok = false;
                }
            }
        }

        $_SESSION['reponse'] = $ok
            ? "Presences mises a jour."
            : "Erreur SQL lors de la mise a jour des presences.";
    }

    header("Location: presence_adherent.php?ida=" . $idaPost . "&idc=" . $idcPost);
    exit;
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// VERIFICATIONS ET LECTURES SQL
$adherent = false;
$cours = false;
$inscrit = false;
$seancesPassees = array();
$prochaineSeance = false;

if ($ida != "" && $idc != "") {
    $resAdh = pg_query_params($connexion, "SELECT ida, nom, prenom FROM adherent WHERE ida = $1", array($ida));
    if ($resAdh) {
        $adherent = pg_fetch_array($resAdh);
    }

    $sqlCours = "SELECT c.idc, d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin
                 FROM cours c
                 JOIN discipline d ON c.idd = d.idd
                 WHERE c.idc = $1";
    $resCours = pg_query_params($connexion, $sqlCours, array($idc));
    if ($resCours) {
        $cours = pg_fetch_array($resCours);
    }

    $resInsc = pg_query_params(
        $connexion,
        "SELECT 1 FROM inscriptioncours WHERE ida = $1 AND idc = $2",
        array($ida, $idc)
    );
    $inscrit = ($resInsc && pg_num_rows($resInsc) > 0);

    if ($adherent && $cours && $inscrit) {
        // Prochaine seance enregistrée (affichage simple)
        $sqlProchaine = "SELECT ids, date, statut
                         FROM seance
                         WHERE idc = $1 AND date >= CURRENT_DATE AND statut <> 'Annulee'
                         ORDER BY date ASC
                         LIMIT 1";
        $resProchaine = pg_query_params($connexion, $sqlProchaine, array($idc));
        if ($resProchaine) {
            $prochaineSeance = pg_fetch_array($resProchaine);
        }

        // Historique des seances passees + presence
        $sqlPassees = "SELECT s.ids, s.date, s.statut,
                              CASE WHEN p.ida IS NOT NULL THEN 1 ELSE 0 END AS est_present
                       FROM seance s
                       LEFT JOIN presence p ON p.ids = s.ids AND p.ida = $1
                       WHERE s.idc = $2 AND s.date < CURRENT_DATE
                       ORDER BY s.date DESC";
        $resPassees = pg_query_params($connexion, $sqlPassees, array($ida, $idc));
        if ($resPassees) {
            while ($row = pg_fetch_array($resPassees)) {
                $seancesPassees[] = $row;
            }
        }
    }
}
?>
<html>
<head>
<title>Asso Sport - Presence adherent</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Presence de l'adherent</h1>
<p>
    <a href="cours.php?ida=<?= htmlspecialchars($ida) ?>">Retour aux cours de l'adherent</a> |
    <a href="adherents.php">Retour aux adherents</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse != ""): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if (!$adherent || !$cours): ?>
    <p>Adherent ou cours introuvable.</p>
<?php elseif (!$inscrit): ?>
    <p>Cet adherent n'est pas inscrit a ce cours.</p>
<?php else: ?>
    <p>
        Adherent : <strong><?= htmlspecialchars($adherent["prenom"]) ?> <?= htmlspecialchars($adherent["nom"]) ?></strong><br>
        Cours : <strong><?= htmlspecialchars($cours["discipline"]) ?></strong> (<?= htmlspecialchars($cours["niveau"]) ?>, <?= htmlspecialchars($cours["heure_debut"]) ?> - <?= htmlspecialchars($cours["heure_fin"]) ?>)
    </p>

    <h2>Prochaine seance</h2>
    <?php if (!$prochaineSeance): ?>
        <p>Aucune seance a venir enregistree.</p>
    <?php else: ?>
        <table border=1>
            <tr>
                <th>Date</th>
                <th>Statut seance</th>
            </tr>
            <tr>
                <td><?= htmlspecialchars($prochaineSeance["date"]) ?></td>
                <td><?= htmlspecialchars($prochaineSeance["statut"]) ?></td>
            </tr>
        </table>
    <?php endif; ?>

    <h2>Historique des presences</h2>
    <?php if (count($seancesPassees) == 0): ?>
        <p>Aucune seance passee pour ce cours.</p>
    <?php else: ?>
        <form method="post" action="presence_adherent.php?ida=<?= htmlspecialchars($ida) ?>&idc=<?= htmlspecialchars($idc) ?>">
            <input type="hidden" name="action" value="enregistrer_presences">
            <input type="hidden" name="ida" value="<?= htmlspecialchars($ida) ?>">
            <input type="hidden" name="idc" value="<?= htmlspecialchars($idc) ?>">

            <table border=1>
                <tr>
                    <th>Date</th>
                    <th>Statut seance</th>
                    <th>Presence</th>
                </tr>
                <?php foreach ($seancesPassees as $s): ?>
                    <?php
                    //je dois choisir si present ou abent juste si la seance est effectuee, sinon je laisse vide
                    if ($s["statut"] === "Effectuee") {
                        $idsPast = $s["ids"];
                        $presentPast = ((int)$s["est_present"] === 1);
                    } else {
                        $idsPast = null;
                        $presentPast = null;
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($s["date"]) ?></td>
                        <td><?= htmlspecialchars($s["statut"]) ?></td>
                        <?php if ($idsPast): ?>
                            <td>
                                <select name="presence[<?= htmlspecialchars($idsPast) ?>]">
                                    <option value="absent" <?= !$presentPast ? "selected" : "" ?>>Absent</option>
                                    <option value="present" <?= $presentPast ? "selected" : "" ?>>Present</option>
                                </select>
                            </td>
                        <?php else: ?>
                            <td>x</td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>

            <p><input type="submit" value="Enregistrer les presences"></p>
        </form>
    <?php endif; ?>
<?php endif; ?>

<?php
pg_close($connexion);
?>
</body>
</html>