<?php
require 'connexion.php';

$id_eleve = (int) ($_GET['id'] ?? 0);
$types = ['penalisation' => 'Pénalisations', 'avertissement' => 'Avertissements', 'retard' => 'Retards', 'absence' => 'Absences'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $onglet = 'identite';
    if ($action === 'ajouter_incident' && isset($types[$_POST['type_incident'] ?? ''])) {
        $pdo->prepare('INSERT INTO incidents (id_eleve, type_incident, motif, date_incident) VALUES (?,?,?,?)')
            ->execute([$id_eleve, $_POST['type_incident'], trim($_POST['motif']), $_POST['date_incident']]);
        $onglet = 'vie';
    }
    if ($action === 'supprimer_incident') {
        $pdo->prepare('DELETE FROM incidents WHERE id_incident = ? AND id_eleve = ?')->execute([(int) $_POST['id_incident'], $id_eleve]);
        $onglet = 'vie';
    }
    if ($action === 'ajouter_paiement') {
        $pdo->prepare('INSERT INTO paiements (id_eleve, mois, montant, date_paiement) VALUES (?,?,?,CURDATE())')
            ->execute([$id_eleve, $_POST['mois'], (float) $_POST['montant']]);
        $onglet = 'ecolage';
    }
    if ($action === 'supprimer_paiement') {
        $pdo->prepare('DELETE FROM paiements WHERE id_paiement = ? AND id_eleve = ?')->execute([(int) $_POST['id_paiement'], $id_eleve]);
        $onglet = 'ecolage';
    }
    if ($action === 'modifier_bilan' && in_array($_POST['decision'] ?? '', ['en_attente', 'passe', 'redouble'], true)) {
        $pdo->prepare('UPDATE eleves SET decision_fin_annee = ?, appreciation = ? WHERE id_eleve = ?')
            ->execute([$_POST['decision'], trim($_POST['appreciation'] ?? ''), $id_eleve]);
        $onglet = 'bilan';
    }
    header("Location: fiche.php?id=$id_eleve#$onglet");
    exit;
}

$eleve = $pdo->query(requete_eleves($pdo, 'WHERE e.id_eleve = ' . $id_eleve))->fetch();
if (!$eleve) {
    header('Location: index.php');
    exit;
}
noter_consultation($id_eleve);

$etat = etat_ecolage($eleve);
$libelles_etat = ['ok' => 'À jour', 'avertissement' => 'À prévenir', 'retard' => 'En retard'];
$echeance = date('10/m/Y', strtotime((int) date('j') > 10 ? 'first day of next month' : 'today'));
$groupes = [];
$liste_incidents = $pdo->prepare('SELECT * FROM incidents WHERE id_eleve = ? ORDER BY date_incident DESC');
$liste_incidents->execute([$id_eleve]);
foreach ($liste_incidents->fetchAll() as $incident) {
    $groupes[$incident['type_incident']][] = $incident;
}
$paiements = $pdo->prepare('SELECT * FROM paiements WHERE id_eleve = ? ORDER BY mois DESC');
$paiements->execute([$id_eleve]);
$paiements = $paiements->fetchAll();
$verdicts = ['en_attente' => 'Décision en attente', 'passe' => 'Passe en classe supérieure', 'redouble' => 'Redouble'];
$infos = [
    'Nom' => $eleve['nom'],
    'Prénom' => $eleve['prenom'],
    'Date de naissance' => $eleve['date_naissance'],
    'Matricule' => $eleve['matricule'],
    'Classe' => $eleve['nom_classe'],
    'Contact du parent' => $eleve['contact_parent'],
    'Nom du père' => $eleve['nom_pere'],
    'Profession du père' => $eleve['profession_pere'],
    'Nom de la mère' => $eleve['nom_mere'],
    'Profession de la mère' => $eleve['profession_mere'],
    'Adresse' => $eleve['adresse'],
];
$messages = [
    'retard' => 'L’écolage de ce mois n’a pas été payé et l’échéance du 10 est dépassée.',
    'avertissement' => 'L’écolage de ce mois n’est pas encore payé. Échéance : le 10.',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($eleve['nom'] . ' ' . $eleve['prenom']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="en-tete">
    <a class="lien-retour" href="<?= $eleve['id_classe'] ? 'classe.php?id=' . $eleve['id_classe'] : 'index.php' ?>">Retour à la classe</a>
    <h1><?= h($eleve['nom'] . ' ' . $eleve['prenom']) ?></h1>
    <span class="pastille pastille-<?= $etat ?>">Écolage : <?= mb_strtolower($libelles_etat[$etat]) ?></span>
</header>

<main class="contenu">
    <?php if ($etat !== 'ok'): ?>
        <div class="alerte alerte-<?= $etat ?>"><?= $messages[$etat] ?></div>
    <?php endif; ?>

    <nav class="onglets">
        <button type="button" data-onglet="identite">Identité</button>
        <button type="button" data-onglet="ecolage">Écolage</button>
        <button type="button" data-onglet="vie">Vie scolaire</button>
        <button type="button" data-onglet="bilan">Fin d’année</button>
    </nav>

    <section class="bloc" data-panneau="identite">
        <h2>Informations personnelles</h2>
        <dl class="liste-infos">
            <?php foreach ($infos as $libelle => $valeur): ?>
                <div><dt><?= $libelle ?></dt><dd><?= h($valeur ?: 'Non renseigné') ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="bloc" data-panneau="ecolage">
        <h2>Écolage</h2>
        <p class="echeance">Situation du mois : <span class="pastille pastille-<?= $etat ?>"><?= $libelles_etat[$etat] ?></span> Prochaine échéance : <strong><?= $echeance ?></strong></p>
        <div class="ecolage-disposition">
            <div class="anneau anneau-<?= niveau_jauge(jauge($eleve)) ?>" style="--p:<?= jauge($eleve) ?>">
                <strong data-compteur="<?= jauge($eleve) ?>" data-suffixe=" %"><?= jauge($eleve) ?> %</strong>
            </div>
            <div class="chiffres-ecolage">
                <div><span>Payé</span><strong><?= ariary($eleve['total_paye']) ?></strong></div>
                <div><span>Total annuel</span><strong><?= ariary($eleve['ecolage_total']) ?></strong></div>
                <div><span>Reste à payer</span><strong><?= ariary($eleve['ecolage_total'] - $eleve['total_paye']) ?></strong></div>
            </div>
        </div>
        <form method="post" class="ligne-formulaire">
            <input type="hidden" name="action" value="ajouter_paiement">
            <input type="month" name="mois" value="<?= date('Y-m') ?>" required>
            <input type="number" name="montant" min="1" placeholder="Montant (Ar)" required>
            <button class="bouton bouton-sombre">Enregistrer le paiement</button>
        </form>
        <ul class="historique">
            <?php foreach ($paiements as $p): ?>
                <li>
                    <span><?= h($p['mois']) ?> : <?= ariary($p['montant']) ?> (reçu le <?= h($p['date_paiement']) ?>)</span>
                    <form method="post" class="formulaire-suppression">
                        <input type="hidden" name="action" value="supprimer_paiement">
                        <input type="hidden" name="id_paiement" value="<?= $p['id_paiement'] ?>">
                        <button class="bouton-texte bouton-danger">Supprimer</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="bloc" data-panneau="vie">
        <h2>Vie scolaire</h2>
        <div class="compteurs">
            <?php foreach ($types as $cle => $libelle): $n = count($groupes[$cle] ?? []); ?>
                <div class="compteur"><strong data-compteur="<?= $n ?>"><?= $n ?></strong><span><?= $libelle ?></span></div>
            <?php endforeach; ?>
        </div>
        <div class="grille-vie">
            <?php foreach ($types as $cle => $libelle): $liste = $groupes[$cle] ?? []; ?>
                <div class="carte-type">
                    <h3><?= $libelle ?> <span class="puce"><?= count($liste) ?></span></h3>
                    <ul class="historique">
                        <?php foreach ($liste as $i): ?>
                            <li>
                                <span><strong><?= h($i['date_incident']) ?></strong> : <?= h($i['motif']) ?></span>
                                <form method="post" class="formulaire-suppression">
                                    <input type="hidden" name="action" value="supprimer_incident">
                                    <input type="hidden" name="id_incident" value="<?= $i['id_incident'] ?>">
                                    <button class="bouton-texte bouton-danger">Supprimer</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form method="post" class="ligne-formulaire">
                        <input type="hidden" name="action" value="ajouter_incident">
                        <input type="hidden" name="type_incident" value="<?= $cle ?>">
                        <input name="motif" placeholder="Motif" required>
                        <input type="date" name="date_incident" value="<?= date('Y-m-d') ?>" required>
                        <button class="bouton bouton-sombre">Ajouter</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="bloc" data-panneau="bilan">
        <h2>Situation à la fin de l’année scolaire</h2>
        <div class="verdict verdict-<?= $eleve['decision_fin_annee'] ?>"><?= $verdicts[$eleve['decision_fin_annee']] ?></div>
        <?php if ($eleve['appreciation']): ?>
            <p class="echeance"><?= h($eleve['appreciation']) ?></p>
        <?php endif; ?>
        <form method="post" class="ligne-formulaire">
            <input type="hidden" name="action" value="modifier_bilan">
            <select name="decision">
                <?php foreach ($verdicts as $cle => $libelle): ?>
                    <option value="<?= $cle ?>" <?= $eleve['decision_fin_annee'] === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
            </select>
            <input name="appreciation" value="<?= h($eleve['appreciation']) ?>" placeholder="Appréciation du conseil de classe" size="40">
            <button class="bouton bouton-sombre">Enregistrer la décision</button>
        </form>
    </section>
</main>
<script src="script.js"></script>
</body>
</html>
