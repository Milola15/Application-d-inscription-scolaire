<?php
function ensureClassesSchema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS classes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            niveau VARCHAR(30) NOT NULL,
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_nom_niveau (nom, niveau)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Ajouter class_id à eleves si elle n'existe pas
    $cols = $pdo->query("SHOW COLUMNS FROM eleves LIKE 'class_id'")->fetch(PDO::FETCH_ASSOC);
    if (!$cols) {
        $pdo->exec("ALTER TABLE eleves ADD COLUMN class_id INT NULL AFTER niveau");
    }

    // Vérifier les colonnes présentes dans classes
    $classCols = $pdo->query("SHOW COLUMNS FROM classes")->fetchAll(PDO::FETCH_ASSOC);
    $classColNames = array_map(static fn($c) => strtolower((string)$c['Field']), $classCols);
    $hasId     = in_array('id',     $classColNames, true);
    $hasNom    = in_array('nom',    $classColNames, true);
    $hasNiveau = in_array('niveau', $classColNames, true);
    $hasActif  = in_array('actif',  $classColNames, true);

    // Compatibilité ancienne structure (colonne "classe" au lieu de "nom")
    if (!$hasNom && in_array('classe', $classColNames, true)) {
        $pdo->exec("ALTER TABLE classes CHANGE classe nom VARCHAR(100) NOT NULL");
        $hasNom = true;
    }

    // Ajouter actif si manquant
    if (!$hasActif) {
        $pdo->exec("ALTER TABLE classes ADD COLUMN actif TINYINT(1) NOT NULL DEFAULT 1");
    }

    // Rattacher eleves.class_id si NULL et classe trouvable (inutile ici car pas de colonne classe/niveau dans eleves)
    // Ce bloc est désactivé car eleves ne contient pas les colonnes classe/niveau
    /*
    if ($hasId && $hasNom && $hasNiveau) {
        $link = $pdo->prepare("
            UPDATE eleves e
            JOIN classes c ON c.id = e.class_id
            SET e.class_id = c.id
            WHERE e.class_id IS NULL
        ");
        $link->execute();
    }
    */
}
?>