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

    if (empty($matricule)) {
        echo json_encode(["status" => "error", "message" => "Matricule vide"]);
        exit;
    }

    // Chercher uniquement dans l'année scolaire ouverte
    $stmt = $pdo->prepare("
        SELECT 
            e.id,
            e.nom_prenom,
            e.niveau,
            e.statut,
            e.a_payer,
            COALESCE(SUM(p.montant), 0) AS total_verse
        FROM eleves e
        INNER JOIN annees_scolaires a ON a.id = e.annee_scolaire_id
        LEFT JOIN paiements p ON p.eleve_id = e.id
        WHERE e.matricule = ? AND a.statut = 'ouverte'
        GROUP BY e.id, e.nom_prenom, e.niveau, e.statut, e.a_payer
        LIMIT 1
    ");
    $stmt->execute([$matricule]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$eleve) {
        echo json_encode([
            "status"  => "error",
            "message" => "Élève introuvable dans l'année scolaire en cours"
        ]);
        exit;
    }

    $a_payer    = (float)$eleve['a_payer'];
    $total_verse = (float)$eleve['total_verse'];
    $reste      = max(0, $a_payer - $total_verse);

    echo json_encode([
        "status"  => "ok",
        "nom"     => $eleve['nom_prenom'],
        "niveau"  => $eleve['niveau'],
        "statut"  => $eleve['statut'],
        "a_payer" => $a_payer,
        "reste"   => $reste
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
?>