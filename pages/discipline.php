<?php
session_start();

require_once __DIR__ . '/../config/connexion_bd.php';

// Ajouter une discipline
if (isset($_POST["action"]) && $_POST["action"] === "ajouter_discipline") {
    $nom = trim($_POST["nom"] ?? '');
    $description = trim($_POST["description"] ?? '');

    if ($nom === '') {
        $_SESSION['reponse'] = "Le nom de la discipline est obligatoire.";
    } else {
        $requeteInsert = "INSERT INTO discipline (nom, description)
                          VALUES ($1, $2)";

        $resInsert = pg_query_params(
            $connexion,
            $requeteInsert,
            array($nom, $description)
        );

        if (!$resInsert) {
            $_SESSION['reponse'] = "Erreur SQL lors de l'ajout. Ce nom de discipline existe peut-être déjà.";
        } else {
            $_SESSION['reponse'] = "Discipline ajoutée.";
        }
    }

    header("Location: discipline.php");
    exit;
}

// Enregistrer les modifications d'une discipline
if (isset($_POST["action"]) && $_POST["action"] === "modifier_discipline") {
    $iddModif = filter_var(
        $_POST["idd"] ?? '',
        FILTER_VALIDATE_INT
    );

    $nomModif = trim($_POST["nom"] ?? '');
    $descriptionModif = trim($_POST["description"] ?? '');

    if ($iddModif === false || $iddModif <= 0 || $nomModif === '') {
        $_SESSION['reponse'] = "Vérifie les informations de la discipline.";
    } else {
        $requeteUpdate = "UPDATE discipline
                          SET nom = $1, description = $2
                          WHERE idd = $3";

        $resUpdate = pg_query_params(
            $connexion,
            $requeteUpdate,
            array($nomModif, $descriptionModif, $iddModif)
        );

        if (!$resUpdate) {
            $_SESSION['reponse'] = "Erreur SQL lors de la modification. Ce nom de discipline existe peut-être déjà.";
        } else {
            $_SESSION['reponse'] = "Discipline modifiée.";
        }
    }

    header("Location: discipline.php");
    exit;
}

// Récupérer le message et le retirer de la session
$reponse = $_SESSION['reponse'] ?? '';
unset($_SESSION['reponse']);

// Récupérer la discipline sélectionnée pour modification
$disciplineAModifier = false;

if (isset($_GET["modifier"])) {
    $idChoisi = filter_var($_GET["modifier"], FILTER_VALIDATE_INT);

    if ($idChoisi !== false && $idChoisi > 0) {
        $resChoisi = pg_query_params(
            $connexion,
            "SELECT idd, nom, description
             FROM discipline
             WHERE idd = $1",
            array($idChoisi)
        );

        if ($resChoisi) {
            $disciplineAModifier = pg_fetch_array($resChoisi);
        }
    }
}

// Récupérer la liste des disciplines
$requeteSelect = "SELECT idd, nom, description
                  FROM discipline
                  ORDER BY nom";

$resultSelect = pg_query($connexion, $requeteSelect);
?>

<link rel="stylesheet" href="../style.css">

<p>
    <a href="../index.php">Retour à l'accueil</a>
</p>

<?php if ($reponse !== ''): ?>
    <p><?= htmlspecialchars($reponse, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($disciplineAModifier): ?>
    <h2>Modifier la discipline</h2>

    <form method="post" action="discipline.php">
        <input type="hidden" name="action" value="modifier_discipline">
        <input type="hidden" name="idd"
               value="<?= (int) $disciplineAModifier['idd'] ?>">

        <table border="0">
            <tr>
                <td>Nom</td>
                <td>
                    <input type="text" name="nom"
                           value="<?= htmlspecialchars($disciplineAModifier['nom'], ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </td>
            </tr>
            <tr>
                <td>Description</td>
                <td>
                    <textarea name="description" rows="4" cols="40"><?= htmlspecialchars($disciplineAModifier['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <input type="submit" value="Enregistrer les modifications">
                </td>
            </tr>
        </table>
    </form>
<?php endif; ?>



<h2>Liste des disciplines</h2>

<?php
if ($resultSelect) {
    echo "<table border=\"1\">";
    echo "<tr>";
    echo "<th>Nom</th>";
    echo "<th>Description</th>";
    echo "<th>Actions</th>";
    echo "</tr>";

    while ($ligne = pg_fetch_array($resultSelect)) {
        $idd = (int) $ligne["idd"];
        $nom = htmlspecialchars($ligne["nom"], ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($ligne["description"] ?? '', ENT_QUOTES, 'UTF-8');

        echo "<tr>";
        echo "<td>$nom</td>";
        echo "<td>$description</td>";
        echo "<td>";
        echo "<a href=\"discipline.php?modifier=$idd\">Modifier</a>";
        echo "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "Erreur lors de la récupération des disciplines.";
}

pg_close($connexion);
?>
<h2>Ajouter une discipline</h2>

<form method="post" action="discipline.php">
    <input type="hidden" name="action" value="ajouter_discipline">

    <table border="0">
        <tr>
            <td>Nom</td>
            <td>
                <input type="text" name="nom" required>
            </td>
        </tr>
        <tr>
            <td>Description</td>
            <td>
                <textarea name="description" rows="4" cols="40"></textarea>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <input type="submit" value="Ajouter la discipline">
            </td>
        </tr>
    </table>
</form>