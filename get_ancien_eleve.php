<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root", "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $matricule = trim($_POST['matricule'] ?? '');
    if ($matricule === '') {
        echo json_encode(['status' => 'error', 'message' => 'Matricule manquant']);
        exit;
    }

    // Récupérer la dernière inscription connue
    $sql = "SELECT e.matricule, e.nom_prenom, e.date_naissance, e.sexe, e.telephone, e.niveau, e.statut, e.classe
            FROM eleves e
            WHERE e.matricule = ?
            ORDER BY e.date_inscription DESC, e.id DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$matricule]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$eleve) {
        echo json_encode(['status' => 'not_found']);
        exit;
    }

    // ===== VÉRIFICATION DETTE =====
    $detteStmt = $pdo->prepare("
        SELECT 
            a.libelle,
            (e.a_payer - COALESCE(SUM(p.montant), 0)) AS reste
        FROM eleves e
        JOIN annees_scolaires a ON a.id = e.annee_scolaire_id
        LEFT JOIN paiements p ON p.eleve_id = e.id
        WHERE e.matricule = ?
        GROUP BY e.id, a.libelle, e.a_payer
        HAVING reste > 0
        ORDER BY e.date_inscription DESC
        LIMIT 1
    ");
    $detteStmt->execute([$matricule]);
    $dette = $detteStmt->fetch(PDO::FETCH_ASSOC);

    if ($dette) {
        echo json_encode([
            'status'   => 'dette',
            'message'  => 'Scolarité non soldée de ' . number_format($dette['reste'], 0, ',', ' ') 
                        . ' FCFA pour l\'année ' . $dette['libelle'] 
                        . '. Régularisez avant inscription.',
            'reste_du' => $dette['reste'],
            'annee'    => $dette['libelle']
        ]);
        exit;
    }

    // ===== RETOURNER LES DONNÉES =====
    $parts = explode(' ', trim($eleve['nom_prenom']), 2);
    echo json_encode([
        'status'         => 'ok',
        'matricule'      => $eleve['matricule'],
        'nom'            => $parts[0] ?? '',
        'prenom'         => $parts[1] ?? '',
        'date_naissance' => $eleve['date_naissance'],
        'sexe'           => $eleve['sexe'],
        'telephone'      => $eleve['telephone'],
        'niveau'         => $eleve['niveau'],
        'statut'         => $eleve['statut'],
        'classe'         => $eleve['classe']
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>