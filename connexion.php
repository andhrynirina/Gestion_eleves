<?php
session_start();
$pdo = new PDO(
    'mysql:host=localhost;dbname=ecole;charset=utf8mb4',
    'root','',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

function h($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function ariary($montant)
{
    return number_format((float) $montant, 0, ',', ' ') . ' Ar';
}

// Échéance 
function etat_ecolage($eleve)
{
    $jour = (int) date('j');
    if ($eleve['mois_paye']) {
        return 'ok';
    }
    if ($jour > 10) {
        return 'retard';
    }
    if ($jour >= 3) {
        return 'avertissement';
    }
    return 'ok';
}

function requete_eleves($pdo, $filtre = '')
{
    $sql = "SELECT e.*, c.nom_classe,
                   (SELECT COUNT(*) FROM incidents i WHERE i.id_eleve = e.id_eleve) AS nb_incidents,
                   COALESCE(SUM(p.montant), 0) AS total_paye,
                   MAX(p.mois = DATE_FORMAT(CURDATE(), '%Y-%m')) AS mois_paye
            FROM eleves e
            LEFT JOIN classes c ON c.id_classe = e.id_classe
            LEFT JOIN paiements p ON p.id_eleve = e.id_eleve
            $filtre
            GROUP BY e.id_eleve, c.nom_classe
            ORDER BY e.nom, e.prenom";
    return $sql;
}

function jauge($eleve)
{
    if ($eleve['ecolage_total'] <= 0) {
        return 0;
    }
    return min(100, round($eleve['total_paye'] / $eleve['ecolage_total'] * 100));
}

function niveau_jauge($pourcentage)
{
    if ($pourcentage >= 70) {
        return 'haut';
    }
    return $pourcentage >= 40 ? 'moyen' : 'bas';
}

function initiales($eleve)
{
    return mb_strtoupper(mb_substr($eleve['prenom'], 0, 1) . mb_substr($eleve['nom'], 0, 1));
}

function puce_eleve($eleve)
{
    return '<a class="puce-eleve" href="fiche.php?id=' . $eleve['id_eleve'] . '">'
        . '<span class="avatar" style="--teinte:' . (($eleve['id_eleve'] * 47) % 360) . '">' . h(initiales($eleve)) . '</span>'
        . '<span><strong>' . h($eleve['nom'] . ' ' . $eleve['prenom']) . '</strong>'
        . '<small>' . h($eleve['nom_classe'] ?? 'Sans classe') . '</small></span></a>';
}

function noter_consultation($id_eleve)
{
    $liste = array_diff($_SESSION['historique'] ?? [], [$id_eleve]);
    array_unshift($liste, $id_eleve);
    $_SESSION['historique'] = array_slice($liste, 0, 3);
}
