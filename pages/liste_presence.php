<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$ids = $_GET["ids"] ?? "";
$idc = $_GET["idc"] ?? "";

// 1. ENREGISTREMENT DES PRESENCES EN POST (uniquement si la seance est Effectuee)
if (isset($_POST["action"]) && $_POST["action"] == "enregistrer_liste_presence") {
    $idsPost = trim($_POST["ids"] ?? "");
    $idcPost = trim($_POST["idc"] ?? "");
    $choix = $_POST["presence"] ?? array();

    if ($idsPost != "" && $idcPost != "" && is_array($choix)) {
        $sqlCheck = "SELECT statut FROM seance WHERE ids = $1 AND idc = $2";
        $resCheck = pg_query_params($connexion, $sqlCheck, array($idsPost, $idcPost));
        $rowCheck = $resCheck ? pg_fetch_array($resCheck) : false;

        if (!$rowCheck || $rowCheck["statut"] !== "Effectuee") {
            $_SESSION['reponse'] = "Impossible d'enregistrer les presences : la seance n'est pas Effectuee.";
        } else {
            $ok = true;

            foreach ($choix as $ida => $etat) {
                if ($etat !== "present" && $etat !== "absent") {
                    continue;
                }

                // Verifie que l'adherent est bien inscrit au cours
                $sqlInsc = "SELECT 1 FROM inscriptioncours WHERE ida = $1 AND idc = $2";
                $resInsc = pg_query_params($connexion, $sqlInsc, array($ida, $idcPost));
                if (!$resInsc || pg_num_rows($resInsc) == 0) {
                    continue;
                }

                if ($etat === "present") {
                    $sqlInsert = "INSERT INTO presence (ida, ids)
                                  VALUES ($1, $2)
                                  ON CONFLICT (ida, ids) DO NOTHING";
                    $res = pg_query_params($connexion, $sqlInsert, array($ida, $idsPost));
                    if (!$res) {
                        $ok = false;
                    }
                } elseif ($etat === "absent") {
                    $sqlDelete = "DELETE FROM presence WHERE ida = $1 AND ids = $2";
                    $res = pg_query_params($connexion, $sqlDelete, array($ida, $idsPost));
                    if (!$res) {
                        $ok = false;
                    }
                }
            }

            $_SESSION['reponse'] = $ok
                ? "Liste des presences enregistree."
                : "Erreur SQL lors de l'enregistrement des presences.";
        }
    }

    header("Location: liste_presence.php?ids=" . urlencode($idsPost) . "&idc=" . urlencode($idcPost));
    exit;
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// 2. LECTURES SQL
$seance = false;
$cours = false;
$inscrits = array();

if ($ids != "" && $idc != "") {
    $sqlSeance = "SELECT ids, date, statut
                  FROM seance
                  WHERE ids = $1 AND idc = $2";
    $resSeance = pg_query_params($connexion, $sqlSeance, array($ids, $idc));
    if ($resSeance) {
        $seance = pg_fetch_array($resSeance);
    }

    $sqlCours = "SELECT c.idc, d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin
                 FROM cours c
                 JOIN discipline d ON c.idd = d.idd
                 WHERE c.idc = $1";
    $resCours = pg_query_params($connexion, $sqlCours, array($idc));
    if ($resCours) {
        $cours = pg_fetch_array($resCours);
    }

    if ($seance && $cours && $seance["statut"] === "Effectuee") {
        $sqlInscrits = "SELECT a.ida, a.nom, a.prenom,
                               CASE WHEN p.ida IS NOT NULL THEN 1 ELSE 0 END AS est_present
                        FROM inscriptioncours ic
                        JOIN adherent a ON a.ida = ic.ida
                        LEFT JOIN presence p ON p.ida = a.ida AND p.ids = $1
                        WHERE ic.idc = $2
                        ORDER BY a.nom, a.prenom";
        $resInscrits = pg_query_params($connexion, $sqlInscrits, array($ids, $idc));
        if ($resInscrits) {
            while ($row = pg_fetch_array($resInscrits)) {
                $inscrits[] = $row;
            }
        }
    }
}
?>
<html>
<head>
<title>Asso Sport - Liste des presences</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Liste des presences de la seance</h1>
<p>
    <a href="seance.php?idc=<?= htmlspecialchars($idc) ?>">Retour aux seances du cours</a> |
    <a href="liste_cours.php">Retour a la liste des cours</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse != ""): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if (!$seance || !$cours): ?>
    <p>Seance ou cours introuvable.</p>
<?php elseif ($seance["statut"] !== "Effectuee"): ?>
    <p>
        Seance du <strong><?= htmlspecialchars($seance["date"]) ?></strong> — Statut : <strong><?= htmlspecialchars($seance["statut"]) ?></strong>.
    </p>
    <p>La liste des presences n'est accessible et modifiable que lorsque la seance a le statut <strong>Effectuee</strong>.</p>
<?php else: ?>
    <p>
        Cours : <strong><?= htmlspecialchars($cours["discipline"]) ?></strong> (<?= htmlspecialchars($cours["niveau"]) ?>, <?= htmlspecialchars($cours["heure_debut"]) ?> - <?= htmlspecialchars($cours["heure_fin"]) ?>)<br>
        Seance : <strong><?= htmlspecialchars($seance["date"]) ?></strong> (Statut : <strong><?= htmlspecialchars($seance["statut"]) ?></strong>)
    </p>

    <?php if (count($inscrits) == 0): ?>
        <p>Aucun adherent inscrit a ce cours.</p>
    <?php else: ?>
        <form method="post" action="liste_presence.php?ids=<?= htmlspecialchars($ids) ?>&idc=<?= htmlspecialchars($idc) ?>">
            <input type="hidden" name="action" value="enregistrer_liste_presence">
            <input type="hidden" name="ids" value="<?= htmlspecialchars($ids) ?>">
            <input type="hidden" name="idc" value="<?= htmlspecialchars($idc) ?>">

            <table border=1>
                <tr>
                    <th>Nom</th>
                    <th>Prenom</th>
                    <th>Presence</th>
                </tr>
                <?php foreach ($inscrits as $adh): ?>
                    <?php
                    $idaAdh = $adh["ida"];
                    $estPresent = ((int)$adh["est_present"] === 1);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($adh["nom"]) ?></td>
                        <td><?= htmlspecialchars($adh["prenom"]) ?></td>
                        <td>
                            <select name="presence[<?= htmlspecialchars($idaAdh) ?>]">
                                <option value="absent" <?= !$estPresent ? "selected" : "" ?>>Absent</option>
                                <option value="present" <?= $estPresent ? "selected" : "" ?>>Present</option>
                            </select>
                        </td>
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