<?php
// Configuration de la base de données
$host = 'localhost';
$dbname = 'nahaclan';
$username = 'root';
$password = '';
require_once __DIR__ . '/auth.php';

try {
    // Connexion à la base de données
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Fermeture automatique des années dépassées
    $pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");

    // Année scolaire active
    $annee_ouverte = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $annee_ouverte_id = $annee_ouverte['id'] ?? null;
    $annee_selectionnee_id = isset($_GET['annee_id']) ? intval($_GET['annee_id']) : intval($annee_ouverte_id ?? 0);
    $annee_selectionnee = null;
    $mode_lecture_seule = false;

    if ($annee_selectionnee_id > 0) {
        $anneeSelStmt = $pdo->prepare("SELECT id, libelle, statut FROM annees_scolaires WHERE id = ?");
        $anneeSelStmt->execute([$annee_selectionnee_id]);
        $annee_selectionnee = $anneeSelStmt->fetch(PDO::FETCH_ASSOC);
        if (!$annee_selectionnee) {
            $annee_selectionnee_id = intval($annee_ouverte_id ?? 0);
        }
    }

    if (!$annee_selectionnee && $annee_ouverte_id) {
        $annee_selectionnee = [
            'id' => $annee_ouverte['id'],
            'libelle' => $annee_ouverte['libelle'],
            'statut' => 'ouverte'
        ];
        $annee_selectionnee_id = intval($annee_ouverte['id']);
    }

    if ($annee_selectionnee && $annee_selectionnee['statut'] !== 'ouverte') {
        $mode_lecture_seule = true;
    }

    // Synchroniser verser depuis paiements pour eviter les ecarts d'affichage.
 $pdo->exec("
    UPDATE eleves e
    LEFT JOIN (
        SELECT eleve_id, COALESCE(SUM(montant), 0) AS total_verse
        FROM paiements
        GROUP BY eleve_id
    ) p ON p.eleve_id = e.id
    SET e.verser = COALESCE(p.total_verse, 0)
");
    // Gestion de la recherche et du tri
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_inscription';
    $order = isset($_GET['order']) && $_GET['order'] == 'asc' ? 'ASC' : 'DESC';
    $filter_statut = isset($_GET['statut']) ? $_GET['statut'] : '';

    // Mapping tri sécurisé pour éviter les injections SQL
    $sort_map = [
    'matricule'        => 'e.matricule',
    'nom_prenom'       => 'e.nom_prenom',
    'classe'           => 'c.nom',
    'a_payer'          => 'e.a_payer',
    'verser'           => 'COALESCE(p.total_verse, 0)',
    'date_inscription' => 'e.date_inscription',
];
$sort_column = $sort_map[$sort] ?? 'e.date_inscription';
    // Récupérer les statistiques (année active uniquement)
   $stats_query = "
    SELECT 
        COUNT(DISTINCT e.id) as total_eleves,
        COALESCE(SUM(e.a_payer), 0) as total_a_payer,
        COALESCE(SUM(COALESCE(p.total_verse, 0)), 0) as total_verse,
        COUNT(DISTINCT e.class_id) as total_classes
    FROM eleves e
    LEFT JOIN classes c ON c.id = e.class_id
    LEFT JOIN (
        SELECT eleve_id, SUM(montant) AS total_verse
        FROM paiements
        GROUP BY eleve_id
    ) p ON p.eleve_id = e.id
    WHERE e.annee_scolaire_id = :annee_id
";
    $stats = [
        'total_eleves' => 0,
        'total_a_payer' => 0,
        'total_verse' => 0,
        'total_classes' => 0
    ];
    if ($annee_selectionnee_id) {
        $stats_stmt = $pdo->prepare($stats_query);
        $stats_stmt->execute([':annee_id' => $annee_selectionnee_id]);
        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Calculer les pourcentages
    $taux_paiement = ($stats['total_a_payer'] ?? 0) > 0 
        ? round((($stats['total_verse'] ?? 0) / $stats['total_a_payer']) * 100) : 0;
    $capacite_totale = 500;
    $taux_inscription = round(($stats['total_eleves'] / $capacite_totale) * 100);

    // Construire la requête avec filtres
    $where_conditions = ["e.annee_scolaire_id = :annee_id"];
    $params = [':annee_id' => $annee_selectionnee_id];
    
    if (!empty($search)) {
        $where_conditions[] = "(e.nom_prenom LIKE :search OR c.nom LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($filter_statut)) {
        if ($filter_statut == 'Soldé') {
            $where_conditions[] = "COALESCE(p.total_verse, 0) >= e.a_payer";
        } elseif ($filter_statut == 'Non payé') {
            $where_conditions[] = "COALESCE(p.total_verse, 0) = 0";
        } elseif ($filter_statut == 'Partiel') {
            $where_conditions[] = "COALESCE(p.total_verse, 0) > 0 AND COALESCE(p.total_verse, 0) < e.a_payer";
        }
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Récupérer les inscriptions avec filtres et tri
    $eleves_query = "
        SELECT 
            e.id,
            e.matricule,
            e.nom_prenom,
            c.nom AS classe,
            e.a_payer,
            COALESCE(p.total_verse, 0) AS verser,
            (e.a_payer - COALESCE(p.total_verse, 0)) AS reste,
            CASE 
                WHEN COALESCE(p.total_verse, 0) >= e.a_payer THEN 'Soldé'
                WHEN COALESCE(p.total_verse, 0) > 0 THEN 'Partiel'
                ELSE 'Non payé'
            END AS statut,
            e.date_inscription
        FROM eleves e
        LEFT JOIN classes c ON c.id = e.class_id
        LEFT JOIN (
            SELECT eleve_id, SUM(montant) AS total_verse
            FROM paiements
            GROUP BY eleve_id
        ) p ON p.eleve_id = e.id
        $where_clause
        ORDER BY $sort_column $order
        LIMIT 10
    ";
    
    $eleves = [];
    if ($annee_selectionnee_id) {
        $stmt = $pdo->prepare($eleves_query);
        $stmt->execute($params);
        $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Gestion de l'export CSV
    if (isset($_GET['export']) && $_GET['export'] == 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=eleves_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        
        fputcsv($output, ['ID', 'Nom & Prénom', 'Classe', 'À payer', 'Versé', 'Reste', 'Statut', 'Date'], ';');
        
        if ($annee_selectionnee_id) {
            $export_query = "
                SELECT 
                    e.*,
                    c.nom AS classe,
                    COALESCE(p.total_verse, 0) AS verser_calcule
                FROM eleves e
                LEFT JOIN classes c ON c.id = e.class_id
                LEFT JOIN (
                    SELECT eleve_id, SUM(montant) AS total_verse
                    FROM paiements
                    GROUP BY eleve_id
                ) p ON p.eleve_id = e.id
                $where_clause
                ORDER BY $sort_column $order
            ";
            $export_stmt = $pdo->prepare($export_query);
            $export_stmt->execute($params);
            
            while ($row = $export_stmt->fetch(PDO::FETCH_ASSOC)) {
                $verse = (float)($row['verser_calcule'] ?? 0);
                $reste = (float)$row['a_payer'] - $verse;
                fputcsv($output, [
                    str_pad($row['id'], 3, '0', STR_PAD_LEFT),
                    $row['nom_prenom'],
                    $row['classe'],
                    $row['a_payer'],
                    $verse,
                    $reste,
                    ($verse >= $row['a_payer'] ? 'Soldé' : ($verse > 0 ? 'Partiel' : 'Non payé')),
                    date('d/m/Y', strtotime($row['date_inscription']))
                ], ';');
            }
        }
        
        fclose($output);
        exit();
    }
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}


// Fonction pour générer les liens de tri
function sortLink($column, $label, $current_sort, $current_order) {
    $new_order = ($current_sort == $column && $current_order == 'desc') ? 'asc' : 'desc';
    $icon = '';
    if ($current_sort == $column) {
        $icon = $current_order == 'desc' ? ' ▼' : ' ▲';
    }
    
    $params = $_GET;
    $params['sort'] = $column;
    $params['order'] = $new_order;
    
    return '<a href="?' . http_build_query($params) . '">' . $label . $icon . '</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GPS Nahaclan</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="responsive1.css">
    <style>
        .dashboard-container {
            grid-template-columns: 240px 1fr;
            grid-template-areas: "sidebar main";
            gap: .75rem;
        }
        .extrabar { display: none; }
        .main-sidebar { padding-top: 10px !important; }
        .main-container { padding: 6px 0 20px !important; }
        .main-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .75rem;
            margin: 0 0 .2rem 0;
            padding: .25rem .55rem;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--box-shadow-card);
        }
        .topbar-datetime {
            font-size: 13px;
            color: var(--text-color-secondary);
            font-weight: 600;
        }
        .main-topbar .right-actions {
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .main-topbar .left-meta {
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .main-topbar .profile {
            display: flex;
            align-items: center;
            gap: .45rem;
            margin: 0;
        }
        .main-topbar .profile-info {
            text-align: right;
            line-height: 1.1;
        }
        .main-topbar .profile-info p,
        .main-topbar .profile-info small {
            margin: 0;
        }
        .main-topbar .profile-image {
            width: 34px;
            height: 34px;
            margin-right: 0;
        }
        .main-topbar .profile-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .main-topbar .toggle-theme {
            background: linear-gradient(135deg, var(--desaturate-cyan), var(--desaturate-fuscha));
            border-radius: 999px;
            padding: 3px;
            display: inline-flex;
            gap: 4px;
            cursor: pointer;
        }
        .main-topbar .toggle-theme span {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .main-topbar .toggle-theme span.active {
            background: linear-gradient(135deg, var(--fuscha), #d81b60);
            color: #fff;
        }
        .main-title { margin: 0 0 1.2rem 0; }
        .search-filter-container {
            background-color: var(--white);
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--box-shadow-card);
            margin-bottom: 2rem;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-box {
            flex: 1;
            min-width: 250px;
        }
        .search-box input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--desaturate-cyan);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--fuscha);
        }
        .filter-box select {
            padding: 12px 15px;
            border: 2px solid var(--desaturate-cyan);
            border-radius: 8px;
            font-size: 16px;
            background-color: var(--white);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .filter-box select:focus {
            outline: none;
            border-color: var(--fuscha);
        }
        .export-btn {
            padding: 12px 24px;
            background-color: var(--cyan);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        .export-btn:hover {
            background-color: var(--fuscha);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .reset-btn {
            padding: 12px 24px;
            background-color: var(--text-color-third);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .reset-btn:hover {
            background-color: var(--text-color-secondary);
            cursor: pointer;
        }
        .recent-orders table thead th a {
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }
        .recent-orders table thead th a:hover {
            color: var(--fuscha);
            cursor: pointer;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        .badge-total {
            background-color: var(--desaturate-cyan);
            color: var(--cyan);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="main-sidebar">
            <div class="aside-header">
                <div class="brand">
                    <img src="logoNahaclan.png" alt="Logo" class="logo">
                    <h3>GPS Nahaclan</h3>
                </div>
                <div class="close" id="closesidebar">
                    <span class="material-icons-sharp">close</span>
                </div>
            </div>
            <div class="sidebar">
                <ul class="list-items">
                    <li class="item">
                        <a href="annee_scolaire.php" class="item">
                            <span class="material-icons-sharp">calendar_today</span>
                            <span>Années Scolaires</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="<?php echo $mode_lecture_seule ? '#' : 'Formulaire2.php'; ?>" class="item" 
                           <?php echo $mode_lecture_seule ? 'style="pointer-events:none;opacity:0.5;" title="Lecture seule"' : ''; ?>>
                            <span class="material-icons-sharp">person_add</span>
                            inscrire un élève
                        </a>
                    </li>
                    <li class="item">
                        <a href="<?php echo $mode_lecture_seule ? '#' : 'modifins.html'; ?>" class="item" 
                           <?php echo $mode_lecture_seule ? 'style="pointer-events:none;opacity:0.5;" title="Lecture seule"' : ''; ?>>
                            <span class="material-icons-sharp">edit</span>
                            <span>Modifier une inscription</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="<?php echo $mode_lecture_seule ? '#' : 'paiement.php'; ?>" class="item" 
                           <?php echo $mode_lecture_seule ? 'style="pointer-events:none;opacity:0.5;" title="Lecture seule"' : ''; ?>>
                            <span class="material-icons-sharp">payment</span>
                            <span>Enregistrer Un paiement</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="listes_paiements.php" class="item">
                            <span class="material-icons-sharp">payment</span>
                            <span>Liste des paiements</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="listes_eleves.php" class="item">
                            <span class="material-icons-sharp">groups_2</span>
                            <span>listes des élèves</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="classes.php" class="item">
                            <span class="material-icons-sharp">class</span>
                            <span>Gestion des classes</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="deconnexion.php" class="item">
                            <span class="material-icons-sharp">logout</span>
                            <span>Deconnexion</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="main-container">
            <header class="main-topbar">
                <div class="left-meta">
                    <div class="topbar-datetime"></div>
                    <div class="profile">
                        <div class="profile-info">
                            <p>Bonjour, <strong><?= htmlspecialchars($_SESSION['pseudo'] ?? 'Utilisateur') ?></strong></p>
                            <small class="text-fuscha">Admin</small>
                        </div>
                        <div class="profile-image">
                            <img src="admin-removebg-preview.png" alt="User Photo" width="100%">
                        </div>
                    </div>
                </div>
                <div class="right-actions">
                    <div class="toggle-theme">
                        <span class="material-icons-sharp active">light_mode</span>
                        <span class="material-icons-sharp">dark_mode</span>
                    </div>
                </div>
            </header>

            <h1 class="main-title">Tableau de bord</h1>

            <?php if ($annee_selectionnee): ?>
                <p style="margin-bottom: 12px;">
                    <strong>Année affichée :</strong> <?php echo htmlspecialchars($annee_selectionnee['libelle']); ?>
                    <?php if ($mode_lecture_seule): ?>
                        <span style="color:#856404;">(Lecture seule)</span>
                    <?php endif; ?>
                </p>
                <?php if ($mode_lecture_seule): ?>
                    <p style="margin-bottom: 12px; color: #856404;">
                        <strong>Mode lecture seule :</strong> consultation uniquement, aucune modification/paiement/inscription autorisée.
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p style="margin-bottom: 12px; color: #dc3545;">
                    <strong>Aucune année scolaire ouverte.</strong> Les statistiques restent vides tant qu'une nouvelle année n'est pas ouverte.
                </p>
            <?php endif; ?>
            
            <!-- Cards avec données dynamiques -->
            <div class="insight">
                <div class="card">
                    <div class="card-container">
                        <div class="card-header">
                            <span class="material-icons-sharp">school</span>
                        </div>
                        <div class="card-body">
                            <div class="card-info">
                                <h3>Totales élèves</h3>
                                <h1><?php echo number_format($stats['total_eleves']); ?></h1>
                            </div>
                            <div class="card-progress">
                                <svg width="96" height="96" class="stroke-yellow">
                                    <circle id="circle1" cx="38" cy="38" r="36"></circle>
                                </svg>
                                <div class="percentage">
                                    <p>+<?php echo $stats['total_eleves']; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <small>Taux d'inscription</small>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-container">
                        <div class="card-header">
                            <span class="material-icons-sharp">payments</span>
                        </div>
                        <div class="card-body">
                            <div class="card-info">
                                <h3>Paiement Reçu</h3>
                                <h1><?php echo number_format($stats['total_verse'] ?? 0, 0, ',', ' '); ?></h1>
                            </div>
                            <div class="card-progress">
                                <svg width="96" height="96" class="stroke-fuscha">
                                    <circle id="circle2" cx="38" cy="38" r="36"></circle>
                                </svg>
                                <div class="percentage">
                                    <p><?php echo $taux_paiement; ?>%</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <small>scolarité total collectée</small>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-container">
                        <div class="card-header">
                            <span class="material-icons-sharp">class</span>
                        </div>
                        <div class="card-body">
                            <div class="card-info">
                                <h3>Classes Active</h3>
                                <h1><?php echo $stats['total_classes']; ?></h1>
                            </div>
                            <div class="card-progress">
                                <svg width="96" height="96">
                                    <circle id="circle3" cx="38" cy="38" r="36" class="stroke-cyan"></circle>
                                </svg>
                                <div class="percentage">
                                    <p><?php echo $stats['total_classes']; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <small>De la Maternelle à la Terminal</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Barre de recherche et filtres -->
            <div class="search-filter-container">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%; align-items: center;">
                    <div class="search-box">
                        <input type="text" name="search" placeholder="Rechercher par nom ou classe..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-box">
                        <select name="statut" onchange="this.form.submit()">
                            <option value="">Tous les statuts</option>
                            <option value="Soldé" <?php echo $filter_statut == 'Soldé' ? 'selected' : ''; ?>>Soldé</option>
                            <option value="Partiel" <?php echo $filter_statut == 'Partiel' ? 'selected' : ''; ?>>Partiel</option>
                            <option value="Non payé" <?php echo $filter_statut == 'Non payé' ? 'selected' : ''; ?>>Non payé</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="export-btn" style="background-color: var(--fuscha);">
                        <span class="material-icons-sharp">search</span>
                        Rechercher
                    </button>
                    
                    <a href="?" class="reset-btn">
                        <span class="material-icons-sharp">refresh</span>
                        Réinitialiser
                    </a>
                    
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" 
                       class="export-btn">
                        <span class="material-icons-sharp">download</span>
                        Télécharger
                    </a>
                </form>
            </div>
            
            <!-- Tableau dynamique -->
            <section class="recent-orders">
                <div class="ro-title">
                    <h2 class="recent-orders-title">
                        Inscription Récentes 
                        <span class="badge badge-total"><?php echo count($eleves); ?> résultats</span>
                    </h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo sortLink('matricule', 'Matricule', $sort, $order); ?></th>
                            <th><?php echo sortLink('nom_prenom', 'Nom & Prénom', $sort, $order); ?></th>
                            <th><?php echo sortLink('classe', 'Classe', $sort, $order); ?></th>
                            <th><?php echo sortLink('a_payer', 'À payer', $sort, $order); ?></th>
                            <th><?php echo sortLink('verser', 'Versé', $sort, $order); ?></th>
                            <th>Reste</th>
                            <th>Statut</th>
                            <th><?php echo sortLink('date_inscription', 'Date', $sort, $order); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($eleves)): ?>
                            <?php foreach ($eleves as $eleve): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(str_pad($eleve['matricule'], 3, '0', STR_PAD_LEFT)); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['nom_prenom']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['classe'] ?? '—'); ?></td>
                                    <td><?php echo number_format($eleve['a_payer'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo number_format($eleve['verser'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo number_format($eleve['reste'], 0, ',', ' '); ?> FCFA</td>
                                    <td class="<?php 
                                        if ($eleve['statut'] == 'Non payé') echo 'text-fuscha';
                                        elseif ($eleve['statut'] == 'Payé') echo 'text-cyan';
                                        elseif ($eleve['statut'] == 'Soldé') echo 'text-green';
                                        else echo 'text-yellow';
                                    ?>">
                                        <?php echo htmlspecialchars($eleve['statut']); ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($eleve['date_inscription'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px;">
                                    Aucun résultat trouvé
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>
        
        <div class="extrabar">
            <header class="header-right" id="#opensidebar">
                <button class="toggle-menu-btn">
                    <span class="material-icons-sharp">menu</span>
                </button>
                <div class="toggle-theme">
                    <span class="material-icons-sharp active">light_mode</span>
                    <span class="material-icons-sharp">dark_mode</span>
                </div>
                <div class="profile">
                    <div class="profile-info">
                        <p>Bonjour, <strong>Admin</strong></p>
                        <small class="text-fuscha">Admin</small>
                    </div>
                    <div class="profile-image">
                        <img src="admin-removebg-preview.png" alt="User Photo" width="100%">
                    </div>
                </div>
            </header>
        </div>
    </div>
    <script src="script2.js"></script>
</body>
</html>