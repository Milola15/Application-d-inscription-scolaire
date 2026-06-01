<?php
/**
 * SCRIPT DE CORRECTION DES ÉLÈVES EXISTANTS
 * Ce script recalcule le montant à payer pour tous les élèves
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);


$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// TARIFS ANNUELS COMPLETS
$tarifs_annuels = [
    // PRIMAIRE
    "Maternelle" => 112000,
    "Cp1" => 130000,
    "Cp2" => 130000,
    "CE1" => 136000,
    "CE2" => 136000,
    "CM1" => 142000,
    "CM2" => 160000,
    
    // COLLÈGE & LYCÉE
    "6" => ["AFF" => 120000, "NAFF" => 230000],
    "5" => ["AFF" => 120000, "NAFF" => 230000],
    "4" => ["AFF" => 120000, "NAFF" => 236000],
    "3" => ["AFF" => 120000, "NAFF" => 236000],
    "2nde" => ["AFF" => 120000, "NAFF" => 260000],
    "1ere" => ["AFF" => 120000, "NAFF" => 260000],
    "Tle" => ["AFF" => 120000, "NAFF" => 284000]
];

$niveaux_primaire = ["Maternelle", "Cp1", "Cp2", "CE1", "CE2", "CM1", "CM2"];

// Récupérer tous les élèves
$eleves = $pdo->query("SELECT id, matricule, nom_prenom, niveau, statut, a_payer, verser FROM eleves")->fetchAll(PDO::FETCH_ASSOC);

echo "<h1> Correction des Montants à Payer</h1>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr style='background: #667eea; color: white;'>
        <th>Matricule</th>
        <th>Nom & Prénom</th>
        <th>Niveau</th>
        <th>Statut</th>
        <th>Ancien a_payer</th>
        <th>Nouveau a_payer</th>
        <th>Résultat</th>
      </tr>";

$count_corriges = 0;

foreach ($eleves as $eleve) {
    $niveau = $eleve['niveau'];
    $statut = $eleve['statut'];
    $ancien_tarif = $eleve['a_payer'];
    
    // Calculer le nouveau tarif
    if (in_array($niveau, $niveaux_primaire)) {
        $nouveau_tarif = $tarifs_annuels[$niveau] ?? 0;
    } else {
        if ($statut == 'AFF' || $statut == 'NAFF') {
            $nouveau_tarif = $tarifs_annuels[$niveau][$statut] ?? 0;
        } else {
            $nouveau_tarif = 0;
        }
    }
    
    // Mettre à jour si nécessaire
    $resultat = "";
    if ($nouveau_tarif > 0 && $ancien_tarif != $nouveau_tarif) {
        $pdo->prepare("UPDATE eleves SET a_payer = ? WHERE id = ?")->execute([$nouveau_tarif, $eleve['id']]);
        $resultat = "<span style='color: green;'>✅ CORRIGÉ</span>";
        $count_corriges++;
    } elseif ($nouveau_tarif == 0) {
        $resultat = "<span style='color: red;'>❌ ERREUR (niveau inconnu)</span>";
    } else {
        $resultat = "<span style='color: gray;'>✓ Déjà correct</span>";
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($eleve['matricule']) . "</td>";
    echo "<td>" . htmlspecialchars($eleve['nom_prenom']) . "</td>";
    echo "<td>" . htmlspecialchars($niveau) . "</td>";
    echo "<td>" . htmlspecialchars($statut) . "</td>";
    echo "<td style='text-align: right;'>" . number_format($ancien_tarif, 0, ',', ' ') . " FCFA</td>";
    echo "<td style='text-align: right; font-weight: bold;'>" . number_format($nouveau_tarif, 0, ',', ' ') . " FCFA</td>";
    echo "<td>$resultat</td>";
    echo "</tr>";
}

echo "</table>";
echo "<br><h2>$count_corriges élève(s) corrigé(s)</h2>";
echo "<br><a href='index.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Retour au tableau de bord</a>";
?>
