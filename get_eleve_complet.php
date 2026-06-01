<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

try {
    if (!isset($_POST['matricule']) || empty(trim($_POST['matricule']))) {
        echo json_encode(['status' => 'error', 'message' => 'Matricule manquant']);
        exit;
    }

    $matricule = trim($_POST['matricule']);

    // Recherche uniquement dans l'année scolaire ouverte
    $anneeOuverteStmt = $pdo->query("SELECT id FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1");
    $anneeOuverte = $anneeOuverteStmt->fetch(PDO::FETCH_ASSOC);
    if (!$anneeOuverte) {
        echo json_encode(['status' => 'error', 'message' => 'Aucune année scolaire ouverte']);
        exit;
    }

    $sql = "SELECT id, matricule, nom_prenom, date_naissance, sexe, telephone, niveau, statut, classe, class_id
            FROM eleves 
            WHERE matricule = ? AND annee_scolaire_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$matricule, $anneeOuverte['id']]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($eleve) {
        // Séparer nom_prenom en nom et prenom pour remplir le formulaire
        $parts = explode(' ', $eleve['nom_prenom'], 2);
        $nom   = $parts[0] ?? '';
        $prenom = $parts[1] ?? '';

        echo json_encode([
            'status'         => 'ok',
            'id'             => $eleve['id'],
            'matricule'      => $eleve['matricule'],
            'nom'            => $nom,
            'prenom'         => $prenom,
            'date_naissance' => $eleve['date_naissance'],
            'sexe'           => $eleve['sexe'],
            'telephone'      => $eleve['telephone'],
            'niveau'         => $eleve['niveau'],
            'statut'         => $eleve['statut'],
            'classe'         => $eleve['classe'],
            'class_id'       => $eleve['class_id']
        ]);
    } else {
        echo json_encode(['status' => 'not_found', 'message' => 'Aucun élève trouvé avec ce matricule']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erreur BDD : ' . $e->getMessage()]);
}
?>