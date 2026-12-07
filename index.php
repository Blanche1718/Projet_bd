<?php
require_once("config/connexion_bd.php");

$requet = "SELECT * FROM Discipline ORDER BY nom";
$result = pg_query($connexion, $requet);
?>
<html>
<head>
<title>Asso Sport - Accueil</title>
</head>
<body>
<h1>Asso Sport</h1>
<!-- Lien vers l'acceuil -->
<p>
<a href="/index.php">Accueil</a> 
<a href="pages/adherents.php">Gestion des adherents</a> |
<a href="pages/ajouter_adherent.php">Ajouter un adherent</a>
<a href="pages/competition.php">Gestion des competitions</a> |
</p>
<h2>Disciplines</h2>
<?php
if ($result) {
    echo "<table border=1>";
    echo "<tr><th>Discipline</th><th>Description</th></tr>";
    while ($ligne = pg_fetch_array($result)) {
        $nom = $ligne["nom"];
        $description = $ligne["description"];
        echo "<tr><td>$nom</td><td>$description</td></tr>";
    }
    echo "</table>";
} else {
    echo "Erreur de requete.";
}
pg_close($connexion);
?>
</body>
</html>
