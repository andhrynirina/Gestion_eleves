<?php
require 'connexion.php';

$recherche = trim($_GET['q'] ?? '');
$classes = $pdo->query('SELECT c.*, COUNT(e.id_eleve) AS nb_eleves FROM classes c LEFT JOIN eleves e ON e.id_classe = c.id_classe GROUP BY c.id_classe ORDER BY c.ordre')->fetchAll();
$base = 'SELECT e.*, c.nom_classe FROM eleves e LEFT JOIN classes c ON c.id_classe = e.id_classe';
$historique = [];
foreach ($_SESSION['historique'] ?? [] as $id) {
    $ligne = $pdo->query("$base WHERE e.id_eleve = " . (int) $id)->fetch();
    if ($ligne) {
        $historique[] = $ligne;
    }
}
$resultats = [];
if ($recherche !== '') {
    $requete = $pdo->prepare("$base WHERE CONCAT(e.nom, ' ', e.prenom, ' ', e.matricule) LIKE ? ORDER BY e.nom LIMIT 20");
    $requete->execute(["%$recherche%"]);
    $resultats = $requete->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des élèves</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="en-tete">
    <h1>Gestion des élèves</h1>
    <form class="zone-recherche" method="get">
        <input type="search" name="q" value="<?= h($recherche) ?>" placeholder="Rechercher un élève">
    </form>
</header>

<main class="contenu">
    <section class="bloc">
        <h2>Derniers élèves recherchés</h2>
        <?php if ($historique): ?>
            <div class="rangee-historique"><?php foreach ($historique as $e) { echo puce_eleve($e); } ?></div>
        <?php else: ?>
            <p class="vide-petit">Aucun élève consulté pour le moment.</p>
        <?php endif; ?>
    </section>

    <?php if ($recherche !== ''): ?>
        <section class="bloc">
            <h2>Résultats</h2>
            <?php if ($resultats): ?>
                <div class="rangee-historique"><?php foreach ($resultats as $e) { echo puce_eleve($e); } ?></div>
            <?php else: ?>
                <p class="vide-petit">Aucun élève trouvé.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <h2 class="titre-section">Classes</h2>
    <div class="grille-classes">
        <?php foreach ($classes as $i => $c): ?>
            <a class="carte-classe" style="--teinte:<?= $i * 50 + 200 ?>" href="classe.php?id=<?= $c['id_classe'] ?>">
                <span><?= h($c['nom_classe']) ?></span>
                <strong data-compteur="<?= $c['nb_eleves'] ?>"><?= $c['nb_eleves'] ?></strong>
                <small><?= $c['nb_eleves'] > 1 ? 'élèves' : 'élève' ?></small>
            </a>
        <?php endforeach; ?>
    </div>
</main>
<script src="script.js"></script>
</body>
</html>
