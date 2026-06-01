<?php
require_once __DIR__ . '/auth.php';

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
require_once __DIR__ . '/classes_bootstrap.php';

try {
    ensureClassesSchema($pdo);

    // Fermeture automatique des années dépassées
    $pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");

    $annee = $pdo->query("SELECT * FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    if (!$annee) {
        die("
        <div style='font-family:Arial;text-align:center;padding:50px;'>
            <h2 style='color:#dc3545;'>Aucune année scolaire ouverte</h2>
            <p>Veuillez d'abord ouvrir une année scolaire avant d'inscrire un élève.</p>
            <a href='annee_scolaire.php' style='background:#667eea;color:white;padding:10px 20px;border-radius:8px;text-decoration:none;'>
                Gérer les années scolaires
            </a>
        </div>");
    }

    $annee_id      = $annee['id'];
    $annee_libelle = $annee['libelle'];

    
    $matricule      = trim($_POST['matricule']);
    $nom            = trim($_POST['nom']);
    $prenom         = trim($_POST['prenom']);
    $nom_prenom     = $nom . ' ' . $prenom;
    $date_naissance = $_POST['date_naissance'];
    $sexe           = $_POST['sexe'];
    $telephone      = $_POST['telephone'];
    $statut         = $_POST['statut'];
    $niveau         = $_POST['niveau'];
    $class_id       = intval($_POST['class_id_hidden'] ?? $_POST['class_id'] ?? 0);
    $classe         = trim($_POST['filiere'] ?? '');

    if ($class_id > 0) {
        $classStmt = $pdo->prepare("SELECT nom FROM classes WHERE id = ? AND actif = 1");
        $classStmt->execute([$class_id]);
        $classRow = $classStmt->fetch(PDO::FETCH_ASSOC);
        if (!$classRow) {
            die("Classe invalide.");
        }
        $classe = $classRow['nom'];
    }

    if ($classe === '') {
        die("Veuillez sélectionner une classe.");
    }

    // ===== VÉRIFICATION DETTE ANCIENNE ANNÉE =====
    $detteStmt = $pdo->prepare("
        SELECT 
            a.libelle,
            (e.a_payer - COALESCE(SUM(p.montant), 0)) AS reste
        FROM eleves e
        JOIN annees_scolaires a ON a.id = e.annee_scolaire_id
        LEFT JOIN paiements p ON p.eleve_id = e.id
        WHERE e.matricule = ? AND e.annee_scolaire_id != ?
        GROUP BY e.id, a.libelle, e.a_payer
        HAVING reste > 0
        ORDER BY e.date_inscription DESC
        LIMIT 1
    ");
    $detteStmt->execute([$matricule, $annee_id]);
    $dette = $detteStmt->fetch(PDO::FETCH_ASSOC);

    if ($dette) {
        die("
        <div style='font-family:Arial;text-align:center;padding:50px;'>
            <h2 style='color:#dc3545;'> Inscription refusée</h2>
            <p>L'élève <strong>" . htmlspecialchars($nom_prenom) . "</strong> 
            a une scolarité non soldée de 
            <strong>" . number_format($dette['reste'], 0, ',', ' ') . " FCFA</strong> 
            pour l'année <strong>" . htmlspecialchars($dette['libelle']) . "</strong>.</p>
            <p>Veuillez régulariser la situation avant de procéder à une nouvelle inscription.</p>
            <a href='paiement.php' style='background:#dc3545;color:white;padding:10px 20px;
            border-radius:8px;text-decoration:none;margin:10px;display:inline-block;'>
                Effectuer un paiement
            </a>
            <a href='Formulaire2.php' style='background:#6c757d;color:white;padding:10px 20px;
            border-radius:8px;text-decoration:none;margin:10px;display:inline-block;'>
                Retour
            </a>
        </div>");
    }
    //  VÉRIFIER SI LE MATRICULE EXISTE DÉJÀ POUR CETTE ANNÉE 
    $check = $pdo->prepare("SELECT id FROM eleves WHERE matricule = ? AND annee_scolaire_id = ?");
    $check->execute([$matricule, $annee_id]);
    if ($check->fetch()) {
        die("ERREUR : Ce matricule est déjà inscrit pour l'année scolaire $annee_libelle !");
    }

    // CALCUL DU MONTANT TOTAL À PAYER 
$niveauxPrimaire = ['Maternelle', 'Cp1', 'Cp2', 'CE1', 'CE2', 'CM1', 'CM2'];
$statutDB = in_array($niveau, $niveauxPrimaire) ? 'NONE' : $statut;

if (!in_array($niveau, $niveauxPrimaire) && empty($statut)) {
    die("Veuillez sélectionner le statut.");
}
$stmtTarif = $pdo->prepare("
    SELECT SUM(montant) as total 
    FROM tarifs 
    WHERE niveau = ? AND statut = ?
");
$stmtTarif->execute([$niveau, $statutDB]);
$rowTarif = $stmtTarif->fetch(PDO::FETCH_ASSOC);
$a_payer = (float)($rowTarif['total'] ?? 0);

if ($a_payer <= 0) {
    die("Aucun tarif configuré pour le niveau '$niveau' / statut '$statutDB'. Vérifiez la table tarifs.");
}

    // ===== INSERTION =====
    $sql = "INSERT INTO eleves 
            (matricule, nom_prenom, date_naissance, sexe, telephone, statut, niveau, class_id, classe, a_payer, verser, date_inscription, annee_scolaire_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW(), ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $matricule,
        $nom_prenom,
        $date_naissance,
        $sexe,
        $telephone,
        $statut,
        $niveau,
        $class_id > 0 ? $class_id : null,
        $classe,
        $a_payer,
        $annee_id
    ]);

    // ===== MESSAGE DE SUCCÈS =====
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <title>Inscription Réussie</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }
            .success-box {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                text-align: center;
                max-width: 500px;
            }
            .success-icon { font-size: 64px; color: #4caf50; margin-bottom: 20px; }
            h1 { color: #333; margin-bottom: 20px; }
            .details {
                background: #f5f5f5;
                padding: 20px;
                border-radius: 10px;
                margin: 20px 0;
                text-align: left;
            }
            .details p { margin: 10px 0; font-size: 16px; }
            .annee-badge {
                display: inline-block;
                background: #e3f2fd;
                color: #1976D2;
                padding: 6px 16px;
                border-radius: 20px;
                font-weight: 700;
                font-size: 15px;
                margin-bottom: 15px;
                border: 1px solid #90caf9;
            }
            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 8px;
                margin: 10px;
                transition: all 0.3s;
            }
            .btn:hover { background: #764ba2; transform: translateY(-2px); }
        </style>
    </head>
    <body>
        <div class='success-box'>
            <div class='success-icon'>✓</div>
            <h1>Inscription Réussie</h1>
            <div class='annee-badge'>Année scolaire : " . htmlspecialchars($annee_libelle) . "</div>
            <div class='details'>
                <p><strong>Matricule :</strong> "       . htmlspecialchars($matricule)  . "</p>
                <p><strong>Nom & Prénom :</strong> "    . htmlspecialchars($nom_prenom) . "</p>
                <p><strong>Niveau :</strong> "          . htmlspecialchars($niveau)     . "</p>
                <p><strong>Classe :</strong> "          . htmlspecialchars($classe)     . "</p>
                <p><strong>Statut :</strong> "          . htmlspecialchars($statut)     . "</p>
                <p><strong>Montant à payer :</strong> " . number_format($a_payer, 0, ',', ' ') . " FCFA</p>
            </div>
            <a href='Formulaire2.php' class='btn'>Nouvelle Inscription</a>
            <a href='paiement.php' class='btn'>Effectuer un Paiement</a>
            <a href='dashboard_inscription.php' class='btn'>Retour accueil</a>
        </div>
    </body>
    </html>";

} catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        die("ERREUR : Le matricule <strong>" . htmlspecialchars($_POST['matricule'] ?? '') . "</strong> est déjà inscrit pour l'année scolaire en cours.");
    }
    die("ERREUR SQL : " . $e->getMessage());
}
?>