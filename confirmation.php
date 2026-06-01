<?php
require_once __DIR__ . '/auth.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement enregistré</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 60px; background: #f5f5f5; }
        .card { background: white; padding: 40px; border-radius: 12px; 
                max-width: 400px; margin: auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .success-icon { font-size: 60px; }
        h2 { color: #2e7d32; }
        .btn { display: inline-block; padding: 12px 30px; background: #1976D2; 
               color: white; border-radius: 8px; text-decoration: none; 
               font-size: 16px; margin-top: 20px; }
        .btn:hover { background: #1565C0; }
        .btn-home { background: #757575; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="success-icon"><span class="material-icons-sharp">check_circle</span></div>
        <h2>Paiement enregistré !</h2>
        <p>Le paiement a été effectué avec succès.</p>
        <a href="recu_paiement.php?id=<?= $id ?>" target="_blank" class="btn">
             Imprimer le reçu PDF
        </a>
        <a href="dashboard_inscription.php" class="btn btn-home">Retour accueil</a>
    </div>
</body>
</html>