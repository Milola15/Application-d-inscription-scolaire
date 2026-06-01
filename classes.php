<?php
require_once __DIR__ . '/auth.php';

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
require_once __DIR__ . '/classes_bootstrap.php';
ensureClassesSchema($pdo);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $nom = trim($_POST['nom'] ?? '');
        $niveau = trim($_POST['niveau'] ?? '');
        if ($nom !== '' && $niveau !== '') {
            $stmt = $pdo->prepare("INSERT IGNORE INTO classes (nom, niveau, actif) VALUES (?, ?, 1)");
            $stmt->execute([$nom, $niveau]);
            $msg = "Classe enregistrée.";
        }
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE classes SET actif = IF(actif=1,0,1) WHERE id=?")->execute([$id]);
            $msg = "Classe mise à jour.";
        }
    }
}

$classes = $pdo->query("SELECT id, nom, niveau, actif FROM classes ORDER BY niveau, nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = ['Maternelle','Cp1','Cp2','CE1','CE2','CM1','CM2','6','5','4','3','2nde','1ere','Tle'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des classes</title>
    <style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    background-color: #eef2f7;
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #2d3748;
    padding: 30px;
}

h1 {
    text-align: center;
    font-size: 22px;
    font-weight: 600;
    color: #314657;
    margin-bottom: 16px;
    letter-spacing: 0.5px;
}


p a {
    display: inline-block;
    background-color: #314657;
    color: #fff;
    text-decoration: none;
    padding: 8px 16px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 16px;
    transition: background-color 0.25s;
}

p a:hover {
    background-color: #243647;
}


p.msg-success {
    display: block;
    background-color: #c6f6d5;
    color: #276749;
    border: 1px solid #9ae6b4;
    padding: 10px 16px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 16px;
    width: auto;
}


form.form-ajout {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    background: #ffffff;
    padding: 14px 18px;
    border-radius: 10px;
    border: 1px solid #d1dce8;
    margin-bottom: 24px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
}

form.form-ajout input[type="text"],
form.form-ajout select {
    padding: 8px 12px;
    border: 1px solid #c9d6e3;
    border-radius: 7px;
    font-size: 13px;
    color: #2d3748;
    background-color: #f8fafc;
    min-width: 180px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

form.form-ajout input[type="text"]:focus,
form.form-ajout select:focus {
    border-color: #314657;
    box-shadow: 0 0 0 3px rgba(49, 70, 87, 0.12);
    background-color: #fff;
}

form.form-ajout input::placeholder {
    color: #a0aec0;
}


.ajouter {
    padding: 8px 18px;
    background-color: #314657;
    color: white;
    border-radius: 7px;
    border: 1px solid transparent;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.25s;
    white-space: nowrap;
}

.ajouter:hover {
    background-color: transparent;
    border-color: #314657;
    color: #314657;
}


table {
    border-collapse: collapse;
    width: 100%;
    background-color: #ffffff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    border: none;
}

thead tr,
table > tbody > tr:first-child,
table tr:first-child {
    background-color: #314657;
}

th {
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    padding: 13px 16px;
    text-align: center;
    white-space: nowrap;
}

td {
    text-align: center;
    padding: 12px 16px;
    font-size: 13px;
    color: #2d3748;
    border-bottom: 1px solid #e8edf3;
    vertical-align: middle;
}

tr:last-child td {
    border-bottom: none;
}

tbody tr:nth-child(even) {
    background-color: #f7fafc;
}

tbody tr:hover {
    background-color: #ddeaf4;
    cursor: pointer;
}


.badge-actif {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background-color: #c6f6d5;
    color: #276749;
}

.badge-inactif {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background-color: #fed7d7;
    color: #9b2c2c;
}


form {
    display: inline;
}

.desactiver {
    padding: 6px 14px;
    border-radius: 7px;
    border: 1px solid transparent;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.25s;
    white-space: nowrap;
    background-color: #8a1616;
    color: white;
}

.desactiver:hover {
    background-color: transparent;
    border-color: #8a1616;
    color: #8a1616;
}

.activer {
    padding: 6px 14px;
    border-radius: 7px;
    border: 1px solid transparent;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.25s;
    white-space: nowrap;
    background-color: #276749;
    color: white;
}

.activer:hover {
    background-color: transparent;
    border-color: #276749;
    color: #276749;
}
    </style>
</head>
<body style="font-family:Arial;padding:20px;">
<h1>Gestion des classes</h1>
<p><a href="index.php">Retour dashboard</a></p>

<form method="post" class="form-ajout">
    <input type="hidden" name="action" value="add">
    <input type="text" name="nom" placeholder="Nom de classe (ex: 6A)" required>
    <select name="niveau" required>
        <option value="">Niveau</option>
        <?php foreach ($niveaux as $n): ?><option value="<?= $n ?>"><?= $n ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="ajouter">Ajouter</button>
</form>
<table border="1" cellpadding="8" cellspacing="0">
    <tr><th>ID</th><th>Classe</th><th>Niveau</th><th>Statut</th><th>Action</th></tr>
    <?php foreach ($classes as $c): ?>
        <tr>
            <td><?= (int)$c['id'] ?></td>
            <td><?= htmlspecialchars($c['nom']) ?></td>
            <td><?= htmlspecialchars($c['niveau']) ?></td>
            <td>
    <span class="<?= $c['actif'] ? 'badge-actif' : 'badge-inactif' ?>">
        <?= $c['actif'] ? 'Active' : 'Inactive' ?>
    </span>
</td>
            <td>
                <form method="post">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="<?= $c['actif'] ? 'desactiver' : 'activer' ?>">
    <?= $c['actif'] ? 'Désactiver' : 'Activer' ?>
</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>
