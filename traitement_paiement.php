<?php
require_once __DIR__ . '/auth.php';

function calculerTotalTarifs(PDO $pdo, string $niveau, string $statut): float
{
    $normalize = static function (string $value): string {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c'
        ]);
        return preg_replace('/[^a-z0-9]/', '', $value);
    };

    $niveauAliases = [
        'maternelle' => ['maternelle', 'mat'],
        'cp1' => ['cp1'],
        'cp2' => ['cp2'],
        'ce1' => ['ce1'],
        'ce2' => ['ce2'],
        'cm1' => ['cm1'],
        'cm2' => ['cm2'],
        '6' => ['6', '6e', '6eme', 'sixieme'],
        '5' => ['5', '5e', '5eme', 'cinquieme'],
        '4' => ['4', '4e', '4eme', 'quatrieme'],
        '3' => ['3', '3e', '3eme', 'troisieme'],
        '2nde' => ['2nde', '2nd', 'seconde'],
        '1ere' => ['1ere', 'premiere'],
        'tle' => ['tle', 'terminale']
    ];
    $statutAliases = [
        '' => ['', 'tous', 'all'],
        'affecte' => ['affecte', 'aff'],
        'nonaffecte' => ['nonaffecte', 'naff'],
        'none'       => ['none']
    ];

    $niveauInput = $normalize($niveau);
    $statutInput = $normalize($statut);
    $niveauxAcceptes = $niveauAliases[$niveauInput] ?? [$niveauInput];
    $statutsAcceptes = $statutAliases[''];
    if ($statutInput !== '') {
        foreach ($statutAliases as $k => $vals) {
            if ($k === $statutInput || in_array($statutInput, $vals, true)) {
                $statutsAcceptes = array_unique(array_merge($statutsAcceptes, $vals));
            }
        }
    }

    $rows = $pdo->query("SELECT * FROM tarifs")->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return 0.0;
    $cols = array_keys($rows[0]);
    $pick = static function (array $all, array $targets): ?string {
        $lower = array_map('strtolower', $all);
        foreach ($targets as $t) {
            $idx = array_search(strtolower($t), $lower, true);
            if ($idx !== false) return $all[$idx];
        }
        return null;
    };
    $colNiveau = $pick($cols, ['niveau', 'classe', 'level']);
    $colStatut = $pick($cols, ['statut', 'type_statut', 'affectation']);
    $colMontant = $pick($cols, ['montant', 'tarif', 'prix', 'amount']);
    if (!$colNiveau || !$colMontant) return 0.0;

    $total = 0.0;
    foreach ($rows as $row) {
        $rowNiveau = $normalize((string)($row[$colNiveau] ?? ''));
        if (!in_array($rowNiveau, $niveauxAcceptes, true)) continue;
        $rowStatut = $colStatut ? $normalize((string)($row[$colStatut] ?? '')) : '';
        if ($rowStatut !== '' && !in_array($rowStatut, $statutsAcceptes, true)) continue;
        $total += (float)($row[$colMontant] ?? 0);
    }
    return $total;
}

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

try {

    $matricule     = trim($_POST['matricule'] ?? '');
    $matriculeNorm = mb_strtoupper(preg_replace('/\s+/', '', $matricule), 'UTF-8');
    $niveau        = trim($_POST['niveau'] ?? '');
    $statut        = trim($_POST['statut'] ?? '');
    $periode       = trim($_POST['periode'] ?? '');
    $mode_paiement = trim($_POST['mode_paiement'] ?? '');
    $date_paiement = trim($_POST['date_paiement'] ?? '');

    $montant = filter_input(INPUT_POST, 'montant', FILTER_VALIDATE_FLOAT);

    if (!$matricule || !$niveau || !$periode || !$mode_paiement || !$date_paiement) {
        die("Tous les champs sont obligatoires.");
    }

    if ($montant === false || $montant <= 0) {
        die("Montant invalide.");
    }

    // Vérifier année scolaire ouverte
    $anneeOuverteStmt = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1");
    $anneeOuverte = $anneeOuverteStmt->fetch();
    if (!$anneeOuverte) {
        die("Aucune année scolaire ouverte. Paiement impossible.");
    }

    // Vérifier élève dans l'année scolaire ouverte uniquement
    // Recherche tolérante: ignore espaces/majuscules sur le matricule.
    $check = $pdo->prepare("
        SELECT id, matricule, niveau, statut, a_payer, verser
        FROM eleves
        WHERE annee_scolaire_id = :annee_id
          AND UPPER(REPLACE(TRIM(matricule), ' ', '')) = :matricule_norm
        ORDER BY id DESC
        LIMIT 1
    ");
    $check->execute([
        ':annee_id' => $anneeOuverte['id'],
        ':matricule_norm' => $matriculeNorm
    ]);
    $eleve = $check->fetch();

    if (!$eleve) {
        die("Élève introuvable dans l'année scolaire en cours.");
    }

   $stmtVerser = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) as total_verse FROM paiements WHERE eleve_id = ?");
$stmtVerser->execute([$eleve['id']]);
$totalVerse = $stmtVerser->fetch()['total_verse'];

$aPayerDepuisTarifs = calculerTotalTarifs($pdo, (string)$eleve['niveau'], (string)$eleve['statut']);
if ($aPayerDepuisTarifs <= 0) {
    die("Aucun tarif configuré pour ce niveau/statut.");
}
$reste = $aPayerDepuisTarifs - $totalVerse;

if ($montant > $reste) {
    die("Le montant dépasse le reste à payer. Reste : " . $reste . " FCFA");
}
    // TRANSACTION
    $pdo->beginTransaction();

    $sql = "INSERT INTO paiements 
            (eleve_id, matricule, niveau, statut, periode, montant, mode_paiement, date_paiement)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $eleve['id'],
        $eleve['matricule'],
        $niveau,
        $statut,
        $periode,
        $montant,
        $mode_paiement,
        $date_paiement
    ]);

    // Mettre à jour le cumul versé de l'élève
   $updateEleve = $pdo->prepare("
    UPDATE eleves SET verser = (
        SELECT COALESCE(SUM(montant), 0) 
        FROM paiements 
        WHERE eleve_id = ?
    ) WHERE id = ?
");
$updateEleve->execute([$eleve['id'], $eleve['id']]);
$pdo->commit();

$paiementId = $pdo->lastInsertId();

// Récupérer l'ID manuellement si lastInsertId échoue
if (empty($paiementId) || $paiementId == '0') {
    $stmtLast = $pdo->prepare("SELECT id FROM paiements WHERE eleve_id = ? ORDER BY id DESC LIMIT 1");
    $stmtLast->execute([$eleve['id']]);
    $rowLast = $stmtLast->fetch();
    if ($rowLast) {
        $paiementId = $rowLast['id'];
    }
}

if (empty($paiementId) || $paiementId == '0') {
    die("Erreur : ID de paiement non récupéré.");
}

$url = 'confirmation.php?id=' . urlencode($paiementId);
header("Location: " . $url);
exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("Erreur lors du traitement du paiement : " . $e->getMessage());
}
?>