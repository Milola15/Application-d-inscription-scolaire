<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root", "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $niveau  = trim($_POST['niveau']  ?? '');
    $statut  = trim($_POST['statut']  ?? '');
    $periode = trim($_POST['periode'] ?? '');

    if ($niveau === '' || $periode === '') { echo "0"; exit; }

    $niveauxPrimaire = ['Maternelle', 'Cp1', 'Cp2', 'CE1', 'CE2', 'CM1', 'CM2'];

    if (in_array($niveau, $niveauxPrimaire)) {
        $stmt = $pdo->prepare("
            SELECT montant FROM tarifs 
            WHERE niveau = ? AND statut = 'NONE' AND periode = ? 
            LIMIT 1
        ");
        $stmt->execute([$niveau, $periode]);
    } else {
        if ($statut === '') { echo "0"; exit; }
        $stmt = $pdo->prepare("
            SELECT montant FROM tarifs 
            WHERE niveau = ? AND statut = ? AND periode = ? 
            LIMIT 1
        ");
        $stmt->execute([$niveau, $statut, $periode]);
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo $row ? (int)$row['montant'] : "0";

} catch (Throwable $e) {
    echo "0";
}
?>