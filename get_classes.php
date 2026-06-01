<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    require_once __DIR__ . '/classes_bootstrap.php';
    ensureClassesSchema($pdo);

    $classCols = $pdo->query("SHOW COLUMNS FROM classes")->fetchAll(PDO::FETCH_ASSOC);
    $classColNames = array_map(static fn($c) => strtolower((string)$c['Field']), $classCols);
    $idExpr = in_array('id', $classColNames, true) ? "id" : "nom AS id";

    $niveau = trim($_GET['niveau'] ?? '');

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

    if ($niveau !== '') {
        $niveauNorm = $normalize($niveau);
        $accepted = $aliases[$niveauNorm] ?? [$niveauNorm];

        $rows = $pdo->query("SELECT $idExpr, nom, niveau, COALESCE(actif,1) AS actif FROM classes ORDER BY nom")
            ->fetchAll(PDO::FETCH_ASSOC);

        $filtered = [];
        foreach ($rows as $row) {
            if ((int)$row['actif'] !== 1) {
                continue;
            }
            $rowLevel = $normalize((string)$row['niveau']);
            if (in_array($rowLevel, $accepted, true)) {
                $filtered[] = [
                    'id' => $row['id'],
                    'nom' => $row['nom'],
                    'niveau' => $row['niveau']
                ];
            }
        }

        $classes = $filtered;
    } else {
        $stmt = $pdo->query("SELECT $idExpr, nom, niveau FROM classes WHERE COALESCE(actif,1) = 1 ORDER BY niveau, nom");
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'status' => 'ok',
        'classes' => $classes
    ]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
