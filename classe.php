<?php
require 'connexion.php';

$id_classe = (int) ($_GET['id'] ?? 0);
$requete = $pdo->prepare('SELECT * FROM classes WHERE id_classe = ?');
$requete->execute([$id_classe]);
$classe = $requete->fetch();
if (!$classe) {
    header('Location: index.php');
    exit;
}

$champs = ['matricule', 'nom', 'prenom', 'date_naissance', 'nom_pere', 'profession_pere', 'nom_mere', 'profession_mere', 'adresse', 'contact_parent', 'ecolage_total'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $valeurs = [];
    foreach ($champs as $champ) {
        $valeur = trim($_POST[$champ] ?? '');
        $valeurs[] = ($valeur === '' && $champ === 'date_naissance') ? null : $valeur;
    }
    if ($action === 'ajouter') {
        $colonnes = implode(', ', $champs) . ', id_classe';
        $marques = implode(', ', array_fill(0, count($champs) + 1, '?'));
        $pdo->prepare("INSERT INTO eleves ($colonnes) VALUES ($marques)")->execute([...$valeurs, $id_classe]);
    }
    if ($action === 'modifier') {
        $assignations = implode(', ', array_map(fn($c) => "$c = ?", $champs));
        $pdo->prepare("UPDATE eleves SET $assignations WHERE id_eleve = ? AND id_classe = ?")->execute([...$valeurs, (int) $_POST['id_eleve'], $id_classe]);
    }
    if ($action === 'supprimer') {
        $pdo->prepare('DELETE FROM eleves WHERE id_eleve = ? AND id_classe = ?')->execute([(int) $_POST['id_eleve'], $id_classe]);
    }
    header("Location: classe.php?id=$id_classe");
    exit;
}

$eleves = $pdo->query(requete_eleves($pdo, 'WHERE e.id_eleve > 0 AND e.id_classe = ' . $id_classe))->fetchAll();
$en_retard = array_filter($eleves, fn($e) => etat_ecolage($e) === 'retard');
$a_prevenir = array_filter($eleves, fn($e) => etat_ecolage($e) === 'avertissement');
$libelles_etat = ['ok' => 'À jour', 'avertissement' => 'À prévenir', 'retard' => 'En retard'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($classe['nom_classe']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="en-tete">
    <a class="lien-retour" href="index.php">Toutes les classes</a>
    <h1><?= h($classe['nom_classe']) ?> <small class="compte"><?= count($eleves) ?> <?= count($eleves) > 1 ? 'élèves' : 'élève' ?></small></h1>
    <button class="bouton bouton-clair" id="bouton-ajouter">Nouvel élève</button>
</header>

<main class="contenu">
    <?php if ($en_retard): ?>
        <div class="alerte alerte-retard"><strong>Écolage en retard (échéance du 10 dépassée) :</strong> <?= h(implode(', ', array_map(fn($e) => $e['nom'] . ' ' . $e['prenom'], $en_retard))) ?></div>
    <?php endif; ?>
    <?php if ($a_prevenir): ?>
        <div class="alerte alerte-avertissement"><strong>Avertissement : échéance le 10 de ce mois pour</strong> <?= h(implode(', ', array_map(fn($e) => $e['nom'] . ' ' . $e['prenom'], $a_prevenir))) ?></div>
    <?php endif; ?>

    <div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Contact du parent</th>
                    <th>Vie scolaire</th>
                    <th>Écolage</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($eleves as $e): $etat = etat_ecolage($e); ?>
                <tr>
                    <td class="identite">
                        <span class="avatar" style="--teinte:<?= ($e['id_eleve'] * 47) % 360 ?>"><?= h(initiales($e)) ?></span>
                        <div>
                            <a class="lien-eleve" href="fiche.php?id=<?= $e['id_eleve'] ?>"><?= h($e['nom'] . ' ' . $e['prenom']) ?></a>
                            <small><?= h($e['matricule']) ?></small>
                        </div>
                    </td>
                    <td><?= h($e['contact_parent'] ?: 'Non renseigné') ?></td>
                    <td><span class="puce"><?= (int) $e['nb_incidents'] ?> <?= $e['nb_incidents'] > 1 ? 'événements' : 'événement' ?></span></td>
                    <td><span class="pastille pastille-<?= $etat ?>"><?= $libelles_etat[$etat] ?></span></td>
                    <td class="colonne-actions">
                        <button class="bouton-texte bouton-modifier" data-eleve="<?= h(json_encode($e)) ?>">Modifier</button>
                        <form method="post" class="formulaire-suppression">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id_eleve" value="<?= $e['id_eleve'] ?>">
                            <button class="bouton-texte bouton-danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$eleves): ?>
                <tr><td colspan="5" class="vide">Aucun élève dans cette classe. Ajoutez le premier avec « Nouvel élève ».</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<dialog class="fenetre fenetre-large" id="fenetre-eleve">
    <form method="post" class="formulaire formulaire-grille">
        <h2 id="titre-fenetre">Nouvel élève</h2>
        <input type="hidden" name="action" value="ajouter">
        <input type="hidden" name="id_eleve">
        <label>Matricule<input name="matricule" required></label>
        <label>Date de naissance<input type="date" name="date_naissance"></label>
        <label>Nom<input name="nom" required></label>
        <label>Prénom<input name="prenom" required></label>
        <label>Nom du père<input name="nom_pere"></label>
        <label>Profession du père<input name="profession_pere"></label>
        <label>Nom de la mère<input name="nom_mere"></label>
        <label>Profession de la mère<input name="profession_mere"></label>
        <label class="pleine">Adresse<input name="adresse"></label>
        <label>Contact du parent<input name="contact_parent"></label>
        <label>Écolage total (Ar)<input type="number" min="0" step="1000" name="ecolage_total" value="0" required></label>
        <div class="boutons-fenetre">
            <button type="button" class="bouton bouton-contour" data-fermer>Annuler</button>
            <button class="bouton bouton-sombre">Enregistrer</button>
        </div>
    </form>
</dialog>
<script src="script.js"></script>
</body>
</html>
