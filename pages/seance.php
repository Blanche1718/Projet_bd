<?php
session_start();
require_once __DIR__ . '/../config/connexion_bd.php';

$idc = $_GET["idc"] ?? "";

// 

// Ajouter une nouvelle seance avec le statut "Planifiee"
if (isset($_POST["action"]) && $_POST["action"] == "ajouter_seance") {
    $idcPost = trim($_POST["idc"] ?? "");
    $dateSeance = trim($_POST["date"] ?? "");
    $statut = "Planifiee";

    if ($idcPost != "" && $dateSeance != "") {
        $sqlInsert = "INSERT INTO seance (date, idc, statut)
                      VALUES ($1, $2, $3)";
        $resInsert = pg_query_params($connexion, $sqlInsert, array($dateSeance, $idcPost, $statut));

        if (!$resInsert) {
            $_SESSION['reponse'] = "Erreur SQL lors de l'ajout de la seance (doublon de date possible).";
        } else {
            $_SESSION['reponse'] = "Nouvelle seance ajoutee.";
        }
    } else {
        $_SESSION['reponse'] = "Veuillez renseigner une date de seance.";
    }

    header("Location: seance.php?idc=" . $idcPost);
    exit;
}

// Modifier le statut d'une seance existante
if (isset($_POST["action"]) && $_POST["action"] == "modifier_statut") {
    $idcPost = trim($_POST["idc"] ?? "");
    $idsPost = trim($_POST["ids"] ?? "");
    $nouveauStatut = trim($_POST["statut"] ?? "");

    $statutsAutorises = array("Planifiee", "Effectuee", "Annulee");
    if ($idcPost != "" && $idsPost != "" && in_array($nouveauStatut, $statutsAutorises, true)) {
        $sqlUpdate = "UPDATE seance
                      SET statut = $1
                      WHERE ids = $2 AND idc = $3";
        $resUpdate = pg_query_params($connexion, $sqlUpdate, array($nouveauStatut, $idsPost, $idcPost));

        if (!$resUpdate) {
            $_SESSION['reponse'] = "Erreur SQL lors de la mise a jour du statut.";
        } else {
            $_SESSION['reponse'] = "Statut de la seance mis a jour.";
        }
    }

    header("Location: seance.php?idc=" . $idcPost);
    exit;
}

$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// 2. LECTURES SQL
$cours = false;
$seances = array();

if ($idc != "") {
    $sqlCours = "SELECT c.idc, d.nom AS discipline, c.niveau, c.jour, c.heure_debut, c.heure_fin,
                        l.nom AS lieu, i.nom AS intervenant_nom, i.prenom AS intervenant_prenom
                 FROM cours c
                 JOIN discipline d ON c.idd = d.idd
                 JOIN lieu l ON c.idl = l.idl
                 JOIN intervenant i ON c.idi = i.idi
                 WHERE c.idc = $1";
    $resCours = pg_query_params($connexion, $sqlCours, array($idc));
    if ($resCours) {
        $cours = pg_fetch_array($resCours);
    }

    if ($cours) {
        $sqlSeances = "SELECT ids, date, statut
                       FROM seance
                       WHERE idc = $1
                       ORDER BY date DESC, ids DESC";
        $resSeances = pg_query_params($connexion, $sqlSeances, array($idc));
        if ($resSeances) {
            while ($row = pg_fetch_array($resSeances)) {
                $seances[] = $row;
            }
        }
    }
}
?>
<html>
<head>
<title>Asso Sport - Seances du cours</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Gestion des seances</h1>
<p>
    <a href="liste_cours.php">Retour a la liste des cours</a> |
    <a href="adherents.php">Retour aux adherents</a> |
    <a href="../index.php">Retour a l'accueil</a>
</p>

<?php if ($reponse != ""): ?>
    <p><strong><?= htmlspecialchars($reponse) ?></strong></p>
<?php endif; ?>

<?php if (!$cours): ?>
    <p>Cours introuvable.</p>
<?php else: ?>
    <p>
        Cours : <strong><?= htmlspecialchars($cours["discipline"]) ?></strong>
        (<?= htmlspecialchars($cours["niveau"]) ?>, jour <?= htmlspecialchars($cours["jour"]) ?>,
        <?= htmlspecialchars($cours["heure_debut"]) ?> - <?= htmlspecialchars($cours["heure_fin"]) ?>)<br>
        Lieu : <strong><?= htmlspecialchars($cours["lieu"]) ?></strong> |
        Intervenant : <strong><?= htmlspecialchars($cours["intervenant_prenom"] . " " . $cours["intervenant_nom"]) ?></strong>
    </p>

    <h2>Ajouter une nouvelle seance</h2>
    <p>Les séances ont lieu de mi-septembre à mi-juillet.</p>
    <form method="post" action="seance.php?idc=<?= htmlspecialchars($idc) ?>">
        <input type="hidden" name="action" value="ajouter_seance">
        <input type="hidden" name="idc" value="<?= htmlspecialchars($idc) ?>">
        <table border=0>
            <tr>
                <td>Date</td>
                <td><input type="date" name="date" required></td>
            </tr>
            <tr>
                <td colspan=2><input type="submit" value="Ajouter la seance"></td>
            </tr>
        </table>
    </form>

    <h2>Seances existantes</h2>
    <?php if (count($seances) == 0): ?>
        <p>Aucune seance enregistree pour ce cours.</p>
    <?php else: ?>
        <table border=1>
            <tr>
                <th>Date</th>
                <th>Statut actuel</th>
                <th>Modifier le statut</th>
                <th>Présences</th>
            </tr>
            <?php foreach ($seances as $s): ?>
                <?php
                $ids = $s["ids"];
                $dateS = $s["date"];
                $statutActuel = $s["statut"];
                ?>
                <tr>
                    <td><?= htmlspecialchars($dateS) ?></td>
                    <td><?= htmlspecialchars($statutActuel) ?></td>
                    <td>
                        <form method="post" action="seance.php?idc=<?= htmlspecialchars($idc) ?>">
                            <input type="hidden" name="action" value="modifier_statut">
                            <input type="hidden" name="idc" value="<?= htmlspecialchars($idc) ?>">
                            <input type="hidden" name="ids" value="<?= htmlspecialchars($ids) ?>">
                            <select name="statut">
                                <option value="Planifiee" <?= ($statutActuel === "Planifiee") ? "selected" : "" ?>>Planifiee</option>
                                <option value="Effectuee" <?= ($statutActuel === "Effectuee") ? "selected" : "" ?>>Effectuee</option>
                                <option value="Annulee" <?= ($statutActuel === "Annulee") ? "selected" : "" ?>>Annulee</option>
                            </select>
                            <input type="submit" value="Enregistrer">
                        </form>
                    </td>
                    <td>
                        <?php if ($statutActuel === "Effectuee"): ?>
                            <a href="liste_presence.php?ids=<?= htmlspecialchars($ids) ?>&idc=<?= htmlspecialchars($idc) ?>">Voir la liste des presences</a>
                        <?php elseif ($statutActuel === "Annulee"): ?>
                            x
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
<?php endif; ?>

<?php
pg_close($connexion);
?>
</body>
</html>