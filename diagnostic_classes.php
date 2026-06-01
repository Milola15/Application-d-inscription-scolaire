<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Diagnostic - Chargement des classes</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .section { background: #f5f5f5; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .error { color: #d32f2f; background: #ffebee; }
        .success { color: #388e3c; background: #e8f5e9; }
        code { background: #e0e0e0; padding: 2px 5px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { text-align: left; padding: 8px; border: 1px solid #ddd; }
        th { background: #2196F3; color: white; }
    </style>
</head>
<body>
    <h1>🔍 Diagnostic - Chargement des classes</h1>

    <?php
    // Test 1: Connexion à la base de données
    echo '<div class="section">';
    echo '<h2>Test 1: Connexion à la BD</h2>';
    
    try {
        $pdo = new PDO(
            "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
            "root",
            "",
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        echo '<p class="success">✅ Connexion réussie</p>';
    } catch (PDOException $e) {
        echo '<p class="error">❌ Erreur connexion: ' . htmlspecialchars($e->getMessage()) . '</p>';
        exit;
    }
    echo '</div>';

    // Test 2: Vérifier si la table classes existe
    echo '<div class="section">';
    echo '<h2>Test 2: Structure de la table <code>classes</code></h2>';
    
    try {
        $exists = $pdo->query("SHOW TABLES LIKE 'classes'")->fetch();
        
        if ($exists) {
            echo '<p class="success">✅ Table <code>classes</code> existe</p>';
            
            $cols = $pdo->query("SHOW COLUMNS FROM classes")->fetchAll(PDO::FETCH_ASSOC);
            echo '<table><tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th></tr>';
            foreach ($cols as $col) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($col['Field']) . '</td>';
                echo '<td>' . htmlspecialchars($col['Type']) . '</td>';
                echo '<td>' . htmlspecialchars($col['Null']) . '</td>';
                echo '<td>' . htmlspecialchars($col['Key'] ?? '-') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p class="error">❌ Table <code>classes</code> n\'existe pas</p>';
        }
    } catch (Exception $e) {
        echo '<p class="error">❌ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    echo '</div>';

    // Test 3: Données dans la table classes
    echo '<div class="section">';
    echo '<h2>Test 3: Données dans <code>classes</code></h2>';
    
    try {
        $count = $pdo->query("SELECT COUNT(*) as cnt FROM classes")->fetch(PDO::FETCH_ASSOC)['cnt'];
        echo '<p>Total de classes: <strong>' . $count . '</strong></p>';
        
        if ($count > 0) {
            $rows = $pdo->query("SELECT * FROM classes LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
            echo '<table><tr><th>ID</th><th>Nom</th><th>Niveau</th><th>Actif</th></tr>';
            foreach ($rows as $row) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['id'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($row['nom'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($row['niveau'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($row['actif'] ?? '-') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p class="error">⚠️ Aucune donnée dans la table classes</p>';
        }
    } catch (Exception $e) {
        echo '<p class="error">❌ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    echo '</div>';

    // Test 4: Données dans la table eleves (source)
    echo '<div class="section">';
    echo '<h2>Test 4: Données dans <code>eleves</code> (source)</h2>';
    
    try {
        $count = $pdo->query("SELECT COUNT(*) as cnt FROM eleves")->fetch(PDO::FETCH_ASSOC)['cnt'];
        echo '<p>Total d\'élèves: <strong>' . $count . '</strong></p>';
        
        // Vérifier les niveaux uniques
        $niveaux = $pdo->query("SELECT DISTINCT niveau FROM eleves ORDER BY niveau")->fetchAll(PDO::FETCH_ASSOC);
        echo '<p><strong>Niveaux uniques:</strong> ' . implode(', ', array_map(fn($n) => htmlspecialchars($n['niveau'] ?? '(vide)'), $niveaux)) . '</p>';
        
        // Vérifier les classes uniques
        $classes = $pdo->query("SELECT DISTINCT classe FROM eleves WHERE classe IS NOT NULL ORDER BY classe")->fetchAll(PDO::FETCH_ASSOC);
        echo '<p><strong>Classes uniques:</strong> ' . implode(', ', array_map(fn($c) => htmlspecialchars($c['classe']), $classes)) . '</p>';
        
        // Quelques exemples
        $samples = $pdo->query("SELECT id, nom, prenom, niveau, classe FROM eleves LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        if ($samples) {
            echo '<p><strong>Exemples d\'élèves:</strong></p>';
            echo '<table><tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Niveau</th><th>Classe</th></tr>';
            foreach ($samples as $s) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($s['id'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($s['nom'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($s['prenom'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($s['niveau'] ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($s['classe'] ?? '-') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
    } catch (Exception $e) {
        echo '<p class="error">❌ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    echo '</div>';

    // Test 5: Simuler l'appel get_classes.php
    echo '<div class="section">';
    echo '<h2>Test 5: Simulation de <code>get_classes.php?niveau=6</code></h2>';
    
    try {
        require_once __DIR__ . '/classes_bootstrap.php';
        ensureClassesSchema($pdo);
        
        $niveau = '6';
        
        $normalize = static function (string $value): string {
            $value = strtolower(trim($value));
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
        
        $aliases = [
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
        
        $niveauNorm = $normalize($niveau);
        $accepted = $aliases[$niveauNorm] ?? [$niveauNorm];
        
        echo '<p>Recherche pour niveau: <code>' . htmlspecialchars($niveau) . '</code></p>';
        echo '<p>Niveau normalisé: <code>' . htmlspecialchars($niveauNorm) . '</code></p>';
        echo '<p>Alias acceptés: <code>' . implode(', ', $accepted) . '</code></p>';
        
        $rows = $pdo->query("SELECT id, nom, niveau, COALESCE(actif,1) AS actif FROM classes ORDER BY nom")
            ->fetchAll(PDO::FETCH_ASSOC);
        
        echo '<p>Total de classes en BD: <strong>' . count($rows) . '</strong></p>';
        
        $filtered = [];
        foreach ($rows as $row) {
            $rowLevel = $normalize((string)$row['niveau']);
            if (in_array($rowLevel, $accepted, true)) {
                $filtered[] = [
                    'id' => $row['id'],
                    'nom' => $row['nom'],
                    'niveau' => $row['niveau']
                ];
            }
        }
        
        echo '<p>Classes filtrées pour niveau <code>' . htmlspecialchars($niveau) . '</code>: <strong>' . count($filtered) . '</strong></p>';
        
        if ($filtered) {
            echo '<table><tr><th>ID</th><th>Nom</th><th>Niveau</th></tr>';
            foreach ($filtered as $c) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($c['id']) . '</td>';
                echo '<td>' . htmlspecialchars($c['nom']) . '</td>';
                echo '<td>' . htmlspecialchars($c['niveau']) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p class="error">⚠️ Aucune classe trouvée pour ce niveau</p>';
        }
    } catch (Exception $e) {
        echo '<p class="error">❌ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    echo '</div>';

    echo '<p style="margin-top: 30px; color: #666;"><small>Généré le ' . date('Y-m-d H:i:s') . '</small></p>';
    ?>
</body>
</html>
