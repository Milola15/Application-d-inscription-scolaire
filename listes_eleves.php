<?php
require_once __DIR__ . '/auth.php';

$host = 'localhost';
$dbname = 'nahaclan';
$username = 'root';
$password = '';



try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fermeture automatique des années dépassées
    $pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");

    // Liste des années scolaires pour filtre
    $annees_scolaires = $pdo->query("SELECT id, libelle, statut FROM annees_scolaires ORDER BY date_debut DESC")->fetchAll(PDO::FETCH_ASSOC);
    $annee_ouverte = $pdo->query("SELECT id FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $annee_id = isset($_GET['annee_id']) && $_GET['annee_id'] !== '' ? intval($_GET['annee_id']) : intval($annee_ouverte['id'] ?? 0);
    $lecture_seule = false;
    if ($annee_id > 0) {
        $stmtAnnee = $pdo->prepare("SELECT statut FROM annees_scolaires WHERE id = ?");
        $stmtAnnee->execute([$annee_id]);
        $currentAnnee = $stmtAnnee->fetch(PDO::FETCH_ASSOC);
        $lecture_seule = !$currentAnnee || $currentAnnee['statut'] !== 'ouverte';
    }
    
    // Gestion de la recherche, du tri et des filtres
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_inscription';
    $order = isset($_GET['order']) && $_GET['order'] == 'asc' ? 'ASC' : 'DESC';
    $filter_niveau = isset($_GET['niveau']) ? $_GET['niveau'] : '';
    $filter_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
    
    // PAGINATION - Configuration
    $items_per_page = 20;
    $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    
    // Statistiques par année
    $stats_query = "SELECT 
        COUNT(*) as total_eleves,
        SUM(a_payer) as total_a_payer,
        SUM(verser) as total_verse
    FROM eleves
    WHERE annee_scolaire_id = :annee_id";
    $stats = ['total_eleves' => 0, 'total_a_payer' => 0, 'total_verse' => 0];
    if ($annee_id > 0) {
        $stats_stmt = $pdo->prepare($stats_query);
        $stats_stmt->execute([':annee_id' => $annee_id]);
        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Construire la requête avec filtres
    $where_conditions = ["annee_scolaire_id = :annee_id"];
    $params = [':annee_id' => $annee_id];
    
    if (!empty($search)) {
        $where_conditions[] = "(nom_prenom LIKE :search OR matricule LIKE :search OR classe LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($filter_niveau)) {
        $where_conditions[] = "niveau = :niveau";
        $params[':niveau'] = $filter_niveau;
    }
    
    if (!empty($filter_statut)) {
        if ($filter_statut == 'Payé') {
            $where_conditions[] = "verser >= a_payer";
        } elseif ($filter_statut == 'Non payé') {
            $where_conditions[] = "verser = 0";
        } elseif ($filter_statut == 'Partiel') {
            $where_conditions[] = "verser > 0 AND verser < a_payer";
        }
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Compter le nombre total d'élèves (pour la pagination)
    $count_query = "SELECT COUNT(*) as total FROM eleves $where_clause";
    $count_stmt = $pdo->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
    $total_eleves = $count_result['total'];
    $total_pages = ceil($total_eleves / $items_per_page);
    
    // Vérifier que la page demandée est valide
    if ($current_page > $total_pages && $total_pages > 0) {
        $current_page = $total_pages;
    }
    
    // Calculer l'offset
    $offset = ($current_page - 1) * $items_per_page;
    
    // Récupérer les élèves avec LIMIT et OFFSET
    $eleves_query = "SELECT 
        id,
        matricule,
        nom_prenom,
        sexe,
        niveau,
        classe,
        telephone,
        a_payer,
        verser,
        (a_payer - verser) as reste,
        CASE 
            WHEN verser >= a_payer THEN 'Payé'
            WHEN verser > 0 THEN 'Partiel'
            ELSE 'Non payé'
        END as statut_paiement,
        date_inscription
    FROM eleves 
    $where_clause
    ORDER BY $sort $order
    LIMIT :limit OFFSET :offset";
    
    $eleves = [];
    if ($annee_id > 0) {
        $stmt = $pdo->prepare($eleves_query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Export CSV
    if (isset($_GET['export']) && $_GET['export'] == 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=liste_eleves_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['Matricule', 'Nom & Prénom', 'Sexe', 'Niveau', 'Classe', 'Téléphone', 'À payer', 'Versé', 'Reste', 'Statut', 'Date'], ';');
        
        // Pour l'export, récupérer TOUS les élèves (pas de pagination)
        $export_query = "SELECT 
            matricule,
            nom_prenom,
            sexe,
            niveau,
            classe,
            telephone,
            a_payer,
            verser,
            (a_payer - verser) as reste,
            CASE 
                WHEN verser >= a_payer THEN 'Payé'
                WHEN verser > 0 THEN 'Partiel'
                ELSE 'Non payé'
            END as statut_paiement,
            date_inscription
        FROM eleves 
        $where_clause
        ORDER BY $sort $order";
        
        $export_stmt = $pdo->prepare($export_query);
        foreach ($params as $key => $value) {
            $export_stmt->bindValue($key, $value);
        }
        $export_stmt->execute();
        $export_eleves = $export_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($export_eleves as $row) {
            fputcsv($output, [
                $row['matricule'],
                $row['nom_prenom'],
                $row['sexe'],
                $row['niveau'],
                $row['classe'],
                $row['telephone'],
                $row['a_payer'],
                $row['verser'],
                $row['reste'],
                $row['statut_paiement'],
                date('d/m/Y', strtotime($row['date_inscription']))
            ], ';');
        }
        
        fclose($output);
        exit();
    }
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}


function sortLink($column, $label, $current_sort, $current_order) {
    $new_order = ($current_sort == $column && $current_order == 'desc') ? 'asc' : 'desc';
    $icon = '';
    if ($current_sort == $column) {
        $icon = $current_order == 'desc' ? ' ▼' : ' ▲';
    }
    
    $params = $_GET;
    $params['sort'] = $column;
    $params['order'] = $new_order;
    $params['page'] = 1; // Réinitialiser à la page 1 lors du tri
    
    return '<a href="?' . http_build_query($params) . '">' . $label . $icon . '</a>';
}

// Fonction pour générer les liens de pagination
function getPaginationLinks($current_page, $total_pages) {
    $links = [];
    $range = 2; // Nombre de pages à afficher avant et après la page actuelle
    
    // Lien "Première page"
    if ($current_page > 1) {
        $params = $_GET;
        $params['page'] = 1;
        $links[] = '<a href="?' . http_build_query($params) . '" class="pagination-link">« Première</a>';
    }
    
    // Lien "Précédent"
    if ($current_page > 1) {
        $params = $_GET;
        $params['page'] = $current_page - 1;
        $links[] = '<a href="?' . http_build_query($params) . '" class="pagination-link">‹ Précédent</a>';
    }
    
    // Calcul de la plage de pages à afficher
    $start_page = max(1, $current_page - $range);
    $end_page = min($total_pages, $current_page + $range);
    
    // Ellipse au début
    if ($start_page > 1) {
        $links[] = '<span class="pagination-ellipsis">...</span>';
    }
    
    // Numéros de pages
    for ($i = $start_page; $i <= $end_page; $i++) {
        $params = $_GET;
        $params['page'] = $i;
        if ($i == $current_page) {
            $links[] = '<span class="pagination-current">' . $i . '</span>';
        } else {
            $links[] = '<a href="?' . http_build_query($params) . '" class="pagination-link">' . $i . '</a>';
        }
    }
    
    // Ellipse à la fin
    if ($end_page < $total_pages) {
        $links[] = '<span class="pagination-ellipsis">...</span>';
    }
    
    // Lien "Suivant"
    if ($current_page < $total_pages) {
        $params = $_GET;
        $params['page'] = $current_page + 1;
        $links[] = '<a href="?' . http_build_query($params) . '" class="pagination-link">Suivant ›</a>';
    }
    
    // Lien "Dernière page"
    if ($current_page < $total_pages) {
        $params = $_GET;
        $params['page'] = $total_pages;
        $links[] = '<a href="?' . http_build_query($params) . '" class="pagination-link">Dernière »</a>';
    }
    
    return implode(' ', $links);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Élèves - GPS Nahaclan</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="liste.css">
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
        
        /* STYLES PAGINATION */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 20px 0;
            padding: 15px;
            background: var(--white);
            border-radius: 8px;
            box-shadow: var(--box-shadow-card);
            flex-wrap: wrap;
        }
        
        .pagination-link {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: var(--text-color);
            background: var(--white);
            transition: all 0.3s ease;
            cursor: pointer;
            font-weight: 500;
        }
        
        .pagination-link:hover {
            background: var(--cyan);
            color: white;
            border-color: var(--cyan);
        }
        
        .pagination-current {
            padding: 8px 12px;
            border: 2px solid var(--cyan);
            border-radius: 4px;
            background: var(--cyan);
            color: white;
            font-weight: bold;
            min-width: 36px;
            text-align: center;
            display: inline-block;
        }
        
        .pagination-ellipsis {
            padding: 8px 4px;
            color: #999;
            font-weight: bold;
        }
        
        .pagination-info {
            font-size: 14px;
            color: var(--text-color-secondary);
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- SIDEBAR -->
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
                        <a href="Formulaire2.php" class="item">
                            <span class="material-icons-sharp">person_add</span>
                            Inscrire un élève
                        </a>
                    </li>
                    <li class="item">
                        <a href="modifins.html" class="item">
                            <span class="material-icons-sharp">edit</span>
                            Modifier une inscription
                        </a>
                    </li>
                    <li class="item">
                        <a href="paiement.php" class="item">
                            <span class="material-icons-sharp">payment</span>
                            Enregistrer un paiement
                        </a>
                    </li>
                    <li class="item">
                        <a href="listes_eleves.php" class="active">
                            <span class="material-icons-sharp">groups_2</span>
                            Liste des élèves
                        </a>
                    </li>
                    <li class="item">
                        <a href="listes_paiements.php" class="item">
                            <span class="material-icons-sharp">payment</span>
                            <span>Liste des paiements</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="index.php" class="item">
                            <span class="material-icons-sharp">dashboard</span>
                            Tableau de bord
                        </a>
                    </li>
                    <li class="item">
                        <a href="deconnexion.php" class="item">
                            <span class="material-icons-sharp">logout</span>
                            Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- MAIN CONTENT -->
        <div class="main-container">
            <header class="main-topbar">
                <div class="left-meta">
                    <div class="topbar-datetime"></div>
                    <div class="profile">
                        <div class="profile-info">
                            <p>Bonjour, <strong>Admin</strong></p>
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
            <h1 class="main-title">Liste Complète des Élèves</h1>
            
            <!-- STATISTIQUES -->
            <div class="stats-cards">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--yellow) 0%, #f39c12 100%);">
                    <h3>Total Élèves</h3>
                    <h1><?php echo number_format($stats['total_eleves']); ?></h1>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--fuscha) 0%, #d81b60 100%);">
                    <h3>Total à Payer</h3>
                    <h1><?php echo number_format($stats['total_a_payer'] ?? 0); ?> FCFA</h1>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, var(--cyan) 0%, #2bbbad 100%);">
                    <h3>Total Versé</h3>
                    <h1><?php echo number_format($stats['total_verse'] ?? 0); ?> FCFA</h1>
                </div>
            </div>
            
            <!-- FILTRES ET RECHERCHE -->
            <div class="search-filter-container">
                <form method="GET" class="filters">
                    <select name="annee_id" required>
                        <option value="">Choisir une année</option>
                        <?php foreach ($annees_scolaires as $annee): ?>
                            <option value="<?php echo $annee['id']; ?>" <?php echo $annee_id == $annee['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($annee['libelle']); ?> (<?php echo htmlspecialchars($annee['statut']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" placeholder=" Rechercher (nom, matricule, classe)" 
                           value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 250px;">
                    
                    <select name="niveau">
                        <option value="">Tous les niveaux</option>
                        <option value="Maternelle" <?php echo $filter_niveau == 'Maternelle' ? 'selected' : ''; ?>>Maternelle</option>
                        <option value="Cp1" <?php echo $filter_niveau == 'Cp1' ? 'selected' : ''; ?>>CP1</option>
                        <option value="Cp2" <?php echo $filter_niveau == 'Cp2' ? 'selected' : ''; ?>>CP2</option>
                        <option value="CE1" <?php echo $filter_niveau == 'CE1' ? 'selected' : ''; ?>>CE1</option>
                        <option value="CE2" <?php echo $filter_niveau == 'CE2' ? 'selected' : ''; ?>>CE2</option>
                        <option value="CM1" <?php echo $filter_niveau == 'CM1' ? 'selected' : ''; ?>>CM1</option>
                        <option value="CM2" <?php echo $filter_niveau == 'CM2' ? 'selected' : ''; ?>>CM2</option>
                        <option value="6" <?php echo $filter_niveau == '6' ? 'selected' : ''; ?>>6ème</option>
                        <option value="5" <?php echo $filter_niveau == '5' ? 'selected' : ''; ?>>5ème</option>
                        <option value="4" <?php echo $filter_niveau == '4' ? 'selected' : ''; ?>>4ème</option>
                        <option value="3" <?php echo $filter_niveau == '3' ? 'selected' : ''; ?>>3ème</option>
                        <option value="2nde" <?php echo $filter_niveau == '2nde' ? 'selected' : ''; ?>>2nde</option>
                        <option value="1ere" <?php echo $filter_niveau == '1ere' ? 'selected' : ''; ?>>1ère</option>
                        <option value="Tle" <?php echo $filter_niveau == 'Tle' ? 'selected' : ''; ?>>Terminale</option>
                    </select>
                    
                    <select name="statut">
                        <option value="">Tous les statuts</option>
                        <option value="Payé" <?php echo $filter_statut == 'Payé' ? 'selected' : ''; ?>>Payé</option>
                        <option value="Partiel" <?php echo $filter_statut == 'Partiel' ? 'selected' : ''; ?>>Partiel</option>
                        <option value="Non payé" <?php echo $filter_statut == 'Non payé' ? 'selected' : ''; ?>>Non payé</option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">
                        <span class="material-icons-sharp">search</span>
                        Rechercher
                    </button>
                    
                    <a href="?" class="btn" style="background-color: #718096; color: white;">
                        <span class="material-icons-sharp">refresh</span>
                        Réinitialiser
                    </a>
                    
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" 
                       class="btn btn-success">
                        <span class="material-icons-sharp">download</span>
                        Exporter CSV
                    </a>
                </form>
            </div>
            
            <!-- TABLEAU DES ÉLÈVES -->
            <div class="table-container">
                <h2 class="table-title">
                    <?php echo $total_eleves; ?> élève(s) trouvé(s)
                </h2>
                <?php if ($lecture_seule): ?>
                    <p style="color:#856404; margin: 0 0 12px 0;"><strong>Mode lecture seule :</strong> cette année scolaire est terminée, modification désactivée.</p>
                <?php endif; ?>
                
                <!-- PAGINATION INFO -->
                <div class="pagination-info">
                    Affichage de <?php echo ($offset + 1); ?> à <?php echo min($offset + $items_per_page, $total_eleves); ?> sur <?php echo $total_eleves; ?> élève(s)
                    <?php if ($total_pages > 1): ?>
                        | Page <?php echo $current_page; ?> sur <?php echo $total_pages; ?>
                    <?php endif; ?>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th><?php echo sortLink('matricule', 'Matricule', $sort, $order); ?></th>
                            <th><?php echo sortLink('nom_prenom', 'Nom & Prénom', $sort, $order); ?></th>
                            <th>Sexe</th>
                            <th><?php echo sortLink('niveau', 'Niveau', $sort, $order); ?></th>
                            <th><?php echo sortLink('classe', 'Classe', $sort, $order); ?></th>
                            <th>Téléphone</th>
                            <th><?php echo sortLink('a_payer', 'À payer', $sort, $order); ?></th>
                            <th><?php echo sortLink('verser', 'Versé', $sort, $order); ?></th>
                            <th>Reste</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($eleves)): ?>
                            <?php foreach ($eleves as $eleve): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($eleve['matricule']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($eleve['nom_prenom']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['sexe']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['niveau']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['classe']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['telephone']); ?></td>
                                    <td><?php echo number_format($eleve['a_payer'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo number_format($eleve['verser'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo number_format($eleve['reste'], 0, ',', ' '); ?> FCFA</td>
                                    <td>
                                        <?php 
                                        $badge_class = 'badge ';
                                        if ($eleve['statut_paiement'] == 'Payé') $badge_class .= 'badge-success';
                                        elseif ($eleve['statut_paiement'] == 'Partiel') $badge_class .= 'badge-warning';
                                        else $badge_class .= 'badge-danger';
                                        ?>
                                        <span class="<?php echo $badge_class; ?>">
                                            <?php echo $eleve['statut_paiement']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php if (!$lecture_seule): ?>
                                                <a href="modifins.html?matricule=<?php echo urlencode($eleve['matricule']); ?>" 
                                                   class="action-btn action-edit" title="Modifier">
                                                    <span class="material-icons-sharp" style="font-size: 16px;">edit</span>
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($eleve['reste'] > 0): ?>
                                                <a href="paiement.php?matricule=<?php echo urlencode($eleve['matricule']); ?>&annee_id=<?php echo $annee_id; ?>" 
                                                   class="action-btn" 
                                                   style="background:#e65100;color:white;padding:4px 8px;border-radius:6px;text-decoration:none;font-size:12px;"
                                                   title="Payer solde restant">
                                                    <span class="material-icons-sharp" style="font-size: 16px;">payment</span>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="no-results">
                                    <span class="material-icons-sharp">search_off</span>
                                    <p>Aucun élève trouvé</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- PAGINATION NAVIGATION -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-container">
                        <?php echo getPaginationLinks($current_page, $total_pages); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- EXTRABAR -->
        <div class="extrabar">
            <header class="header-right">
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