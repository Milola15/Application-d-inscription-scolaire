<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    $matricule = trim($_POST['matricule'] ?? '');
    
    if (empty($matricule)) {
        echo json_encode(["status" => "error", "message" => "Matricule vide"]);
        exit;
    }
    
    $sql = "SELECT id, matricule, nom, prenom, sexe, date_naissance, 
                   telephone, statut, niveau, classe, verser
            FROM eleves 
            WHERE matricule = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$matricule]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        echo json_encode([
            "status" => "ok",
            "id" => $eleve['id'],
            "matricule" => $eleve['matricule'],
            "nom" => $eleve['nom'],
            "prenom" => $eleve['prenom'],
            "sexe" => $eleve['sexe'],
            "date_naissance" => $eleve['date_naissance'],
            "telephone" => $eleve['telephone'],
            "statut" => $eleve['statut'],
            "niveau" => $eleve['niveau'],
            "classe" => $eleve['classe'],
            "verser" => $eleve['verser']
        ]);
    } else {
        echo json_encode(["status" => "notfound"]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error", 
        "message" => $e->getMessage()
    ]);
}
?>