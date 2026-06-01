<?php
require_once __DIR__ . '/auth.php';

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
require_once __DIR__ . '/classes_bootstrap.php';

$tarifs = [
    "Maternelle" => 112000,
    "Cp1"        => 130000,
    "Cp2"        => 130000,
    "CE1"        => 136000,
    "CE2"        => 136000,
    "CM1"        => 142000,
    "CM2"        => 160000,
    "6"    => ["Affecté" => 120000, "Non-Affecté" => 230000],
    "5"    => ["Affecté" => 120000, "Non-Affecté" => 230000],
    "4"    => ["Affecté" => 120000, "Non-Affecté" => 236000],
    "3"    => ["Affecté" => 120000, "Non-Affecté" => 236000],
    "2nde" => ["Affecté" => 120000, "Non-Affecté" => 260000],
    "1ere" => ["Affecté" => 120000, "Non-Affecté" => 260000],
    "Tle"  => ["Affecté" => 120000, "Non-Affecté" => 284000],
];

$niveaux_primaire = ["Maternelle", "Cp1", "Cp2", "CE1", "CE2", "CM1", "CM2"];

try {
    ensureClassesSchema($pdo);
    // Autoriser les modifications uniquement pour l'année ouverte
    $anneeOuverteStmt = $pdo->query("SELECT id FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1");
    $anneeOuverte = $anneeOuverteStmt->fetch(PDO::FETCH_ASSOC);
    if (!$anneeOuverte) {
        die(" ERREUR : Aucune année scolaire ouverte. Modification impossible.");
    }

    $id             = $_POST['id'];
    $matricule      = trim($_POST['matricule']);
    $nom            = trim($_POST['nom']);
    $prenom         = trim($_POST['prenom']);
    $nom_prenom     = $nom . ' ' . $prenom;
    $sexe           = $_POST['sexe'];
    $date_naissance = $_POST['date_naissance'];
    $telephone      = trim($_POST['telephone']);
    $niveau         = $_POST['niveau'];
    $class_id       = intval($_POST['class_id'] ?? 0);
    $classe         = trim($_POST['classe'] ?? '');
    if ($class_id > 0) {
        $classStmt = $pdo->prepare("SELECT nom FROM classes WHERE id = ? AND actif = 1");
        $classStmt->execute([$class_id]);
        $classRow = $classStmt->fetch(PDO::FETCH_ASSOC);
        if (!$classRow) {
            die(" ERREUR : Classe invalide.");
        }
        $classe = $classRow['nom'];
    }
    if ($classe === '') {
        die(" ERREUR : Veuillez sélectionner une classe.");
    }

    // Gestion du statut et calcul du tarif
    if (in_array($niveau, $niveaux_primaire)) {
        $statut    = 'NONE';
        $a_payer   = $tarifs[$niveau];
    } else {
        $statut = $_POST['statut'];
        if (empty($statut) || $statut == 'NONE') {
            die(" ERREUR : Le statut est obligatoire pour collège et lycée.");
        }
        // Convertir AFF/NAFF vers Affecté/Non-Affecté
        $statut_db = ($statut == 'AFF') ? 'Affecté' : 'Non-Affecté';
        $a_payer   = $tarifs[$niveau][$statut_db] ?? 0;
        $statut    = $statut_db;
    }

    // Vérifier que l'élève appartient à l'année ouverte
    $check = $pdo->prepare("SELECT verser FROM eleves WHERE id = ? AND annee_scolaire_id = ?");
    $check->execute([$id, $anneeOuverte['id']]);
    $ancien = $check->fetch(PDO::FETCH_ASSOC);

    if (!$ancien) {
        die(" ERREUR : Élève introuvable.");
    }

    // Mise à jour — on utilise nom_prenom, pas nom/prenom séparément
    $sql = "UPDATE eleves 
            SET nom_prenom = ?, sexe = ?, date_naissance = ?, 
                telephone = ?, statut = ?, niveau = ?, class_id = ?, classe = ?, a_payer = ?
            WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $nom_prenom,
        $sexe,
        $date_naissance,
        $telephone,
        $statut,
        $niveau,
        $class_id > 0 ? $class_id : null,
        $classe,
        $a_payer,
        $id
    ]);

    header("Location: index.php?success=modification&matricule=" . urlencode($matricule));
    exit;

} catch (PDOException $e) {
    die(" ERREUR SQL : " . $e->getMessage());
}
?>