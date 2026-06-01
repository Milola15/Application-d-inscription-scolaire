<?php

// liste_paiements.php — Liste des paiements échelonnés par élève

require_once __DIR__ . '/auth.php';
include 'config.php'; // Ta connexion PDO (base: nahaclan)
$pdo = $conn;
$pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");


// FILTRES (optionnels, passés en GET via le formulaire de recherche)

$filtre_matricule = trim($_GET['matricule'] ?? '');
$filtre_nom       = trim($_GET['nom'] ?? '');
$filtre_niveau    = trim($_GET['niveau'] ?? '');
$filtre_periode   = trim($_GET['periode'] ?? '');
$filtre_date      = trim($_GET['date'] ?? '');
$filtre_date_debut = trim($_GET['date_debut'] ?? '');
$filtre_date_fin   = trim($_GET['date_fin'] ?? '');
$filtre_annee_id   = intval($_GET['annee_id'] ?? 0);
$annee_ouverte = $pdo->query("SELECT id FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($filtre_annee_id <= 0) {
    $filtre_annee_id = intval($annee_ouverte['id'] ?? 0);
}
$annees = $pdo->query("SELECT id, libelle, statut FROM annees_scolaires ORDER BY date_debut DESC")->fetchAll(PDO::FETCH_ASSOC);

// PAGINATION - Configuration
$items_per_page = 20;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// REQUÊTE PRINCIPALE
// On récupère TOUS les élèves avec le cumul de leurs paiements
// et le reste à payer, groupés par élève.

$conditions = [];
$params     = [];

if ($filtre_annee_id > 0) {
    $conditions[] = "e.annee_scolaire_id = ?";
    $params[] = $filtre_annee_id;
}

if ($filtre_matricule) {
    $conditions[] = "e.matricule LIKE ?";
    $params[]     = '%' . $filtre_matricule . '%';
}
if ($filtre_nom) {
    $conditions[] = "e.nom_prenom LIKE ?";
    $params[]     = '%' . $filtre_nom . '%';
}
if ($filtre_niveau) {
    $conditions[] = "e.niveau = ?";
    $params[]     = $filtre_niveau;
}
if ($filtre_periode) {
    $conditions[] = "p.periode = ?";
    $params[] = $filtre_periode;
}
if ($filtre_date) {
    $conditions[] = "p.date_paiement = ?";
    $params[] = $filtre_date;
}
if ($filtre_date_debut) {
    $conditions[] = "p.date_paiement >= ?";
    $params[] = $filtre_date_debut;
}
if ($filtre_date_fin) {
    $conditions[] = "p.date_paiement <= ?";
    $params[] = $filtre_date_fin;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Compter le nombre total d'élèves (pour la pagination)
$count_query = "
    SELECT COUNT(DISTINCT e.id) as total
    FROM eleves e
    LEFT JOIN paiements p ON p.eleve_id = e.id
    $where
";
$count_stmt = $pdo->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key + 1, $value);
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

// On regroupe les paiements par élève avec SUM() et COUNT()
$sql_eleves = "
    SELECT
        e.id,
        e.matricule,
        e.nom_prenom,
        e.niveau,
        e.statut,
        e.a_payer,
        e.verser,
        (e.a_payer - e.verser) AS reste,
        COUNT(DISTINCT p.id)   AS nb_paiements,
        MAX(p.date_paiement)   AS dernier_paiement
    FROM eleves e
    LEFT JOIN paiements p ON p.eleve_id = e.id
    $where
    GROUP BY e.id, e.matricule, e.nom_prenom, e.niveau, e.statut, e.a_payer, e.verser
    ORDER BY e.niveau, e.nom_prenom
    LIMIT ? OFFSET ?
";

$stmt = $pdo->prepare($sql_eleves);
// Exécuter avec tous les paramètres + limit et offset
$exec_params = array_merge($params, [$items_per_page, $offset]);
$stmt->execute($exec_params);
$eleves = $stmt->fetchAll();


// POUR CHAQUE ÉLÈVE : on récupère le détail de ses paiements
// (toutes les périodes payées avec leurs montants)
// On prépare la requête une seule fois, on l'exécutera dans la boucle
$sql_detail = "
    SELECT id, periode, montant, mode_paiement, date_paiement
    FROM paiements
    WHERE eleve_id = ?
      AND (? = '' OR periode = ?)
      AND (? = '' OR date_paiement = ?)
      AND (? = '' OR date_paiement >= ?)
      AND (? = '' OR date_paiement <= ?)
    ORDER BY date_paiement ASC
";
$stmt_detail = $pdo->prepare($sql_detail);

// On construit un tableau associatif : [eleve_id => [paiements]]
$paiements_par_eleve = [];
foreach ($eleves as $eleve) {
    $stmt_detail->execute([
        $eleve['id'],
        $filtre_periode, $filtre_periode,
        $filtre_date, $filtre_date,
        $filtre_date_debut, $filtre_date_debut,
        $filtre_date_fin, $filtre_date_fin
    ]);
    $paiements_par_eleve[$eleve['id']] = $stmt_detail->fetchAll();
}

// STATISTIQUES GLOBALES (affichées en haut de la page)
$stats = ['total_eleves' => 0, 'total_a_payer' => 0, 'total_verse' => 0, 'total_reste' => 0];
$conditions_stats = [];
$params_stats = [];
if ($filtre_annee_id > 0) {
    $conditions_stats[] = "e.annee_scolaire_id = ?";
    $params_stats[] = $filtre_annee_id;
}
$where_stats = $conditions_stats ? "WHERE " . implode(" AND ", $conditions_stats) : "";
$stmt_stats = $pdo->prepare("
    SELECT
        COUNT(DISTINCT e.id)      AS total_eleves,
        COALESCE(SUM(e.a_payer),0) AS total_a_payer,
        COALESCE(SUM(e.verser),0) AS total_verse,
        COALESCE(SUM(e.a_payer - e.verser),0) AS total_reste
    FROM eleves e
    $where_stats
");
$stmt_stats->execute($params_stats);
$stats = $stmt_stats->fetch();


// LISTE DES NIVEAUX pour le filtre

$niveaux = ['Maternelle','Cp1','Cp2','CE1','CE2','CM1','CM2',
            '6','5','4','3','2nde','1ere','Tle'];
$periodes = ['inscription','septembre','octobre','novembre','decembre'];


// FONCTION D'AFFICHAGE DU BADGE STATUT

function badge_statut($reste, $a_payer) {
    if ($reste <= 0)
        return '<span class="badge badge-ok">Soldé</span>';
    if ($reste < $a_payer)
        return '<span class="badge badge-partial">Partiel</span>';
    return '<span class="badge badge-pending">Non payé</span>';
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
    <title>Paiements échelonnés par élève</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light); color: var(--text-color-primary); }

        .page-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: linear-gradient(135deg, var(--fuscha), var(--cyan));
            color: white;
            padding: 24px 32px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }
        .page-header h1 { font-size: 22px; 
        font-weight: 600; }
        .page-header p  { font-size: 13px;
         opacity: .8;
          margin-top: 4px; }
          .page-header h4{
            margin-left: auto;

          }
        .btn-export {
            background: white;
            color: #1a237e;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-left: 5px;
        }

        
        .stats-bar {
            display: flex;
            gap: 16px;
            padding: 20px 32px;
            flex-wrap: wrap;
        }
        .stat-card {
            background: var(--white);
            border-radius: 10px;
            padding: 16px 20px;
            flex: 1;
            min-width: 160px;
            box-shadow: var(--box-shadow-card);
            border-top: 4px solid var(--yellow);
        }
        .stat-card.vert  { border-top-color: var(--fuscha); }
        .stat-card.rouge { border-top-color: #c62828; }
        .stat-card.orange{ border-top-color: var(--cyan); }
        .stat-card .label { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: .5px; }
        .stat-card .value { font-size: 22px; font-weight: 700; margin-top: 4px; }

        
        .filtres {
            background: var(--white);
            padding: 16px 32px;
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
            border-bottom: 1px solid #e0e0e0;
        }
        .filtres label { font-size: 12px; color: #555; font-weight: 600; display: block; margin-bottom: 4px; }
        .filtres input, .filtres select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 13px;
            min-width: 140px;
        }
        .btn-filtre {
            background: #1a237e;
            color: white;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-reset {
            background: #eee;
            color: #555;
            border: none;
            padding: 9px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
        }

        
        .content { padding: 24px 32px; }

       
        .eleve-card {
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
            margin-bottom: 16px;
            overflow: hidden;
        }

        /* En-tête de la carte élève */
        .eleve-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            background: #f8f9ff;
            border-bottom: 1px solid #e8eaf6;
            cursor: pointer;
            flex-wrap: wrap;
            gap: 8px;
        }
        .eleve-header:hover { background: #e8eaf6; }
        .eleve-info { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .eleve-avatar {
            width: 40px; height: 40px;
            background: #1a237e;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            flex-shrink: 0;
        }
        .eleve-nom   { font-weight: 600; font-size: 15px; }
        .eleve-meta  { font-size: 12px; color: #666; margin-top: 2px; }
        .eleve-right { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }

        /* Progression */
        .progress-wrap { min-width: 160px; }
        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #555;
            margin-bottom: 4px;
        }
        .progress-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: #2e7d32;
            transition: width .4s;
        }
        .progress-fill.danger  { background: #c62828; }
        .progress-fill.warning { background: #e65100; }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-ok      { background: #e8f5e9; color: #1b5e20; }
        .badge-partial { background: #fff3e0; color: #bf360c; }
        .badge-pending { background: #ffebee; color: #b71c1c; }

        
        .toggle-icon { font-size: 14px; color: #888; transition: transform .3s; }
        .toggle-icon.open { transform: rotate(180deg); }

        /* Détail paiements */
        .eleve-detail { display: none; padding: 0 20px 20px; }
        .eleve-detail.open { display: block; }

        /* Tableau des paiements */
        .paiements-table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        .paiements-table th {
            text-align: left;
            padding: 10px 12px;
            background: #e8eaf6;
            color: #1a237e;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        .paiements-table td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; }
        .paiements-table tr:last-child td { border-bottom: none; }
        .paiements-table tr:hover td { background: #fafafa; }

        /* Ligne récapitulatif */
        .recap-row { background: #f8f9ff; }
        .recap-row td { font-weight: 600; }

        /* Période pill */
        .periode-pill {
            display: inline-block;
            background: #e8eaf6;
            color: #1a237e;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }

        /* Message vide */
        .aucun-paiement { text-align: center; color: #999; padding: 20px; font-style: italic; font-size: 13px; }

        /* Résumé financier sous le tableau */
        .resume-financier {
            display: flex;
            gap: 16px;
            margin-top: 16px;
            flex-wrap: wrap;
        }
        .rf-item {
            flex: 1;
            min-width: 130px;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
        }
        .rf-item.total    { background: #e8eaf6; }
        .rf-item.verse    { background: #e8f5e9; }
        .rf-item.reste    { background: #ffebee; }
        .rf-item .rf-val  { font-size: 18px; font-weight: 700; margin-top: 4px; }
        .rf-item.total .rf-val { color: #1a237e; }
        .rf-item.verse .rf-val { color: #2e7d32; }
        .rf-item.reste .rf-val { color: #c62828; }

        /* Vide global */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #aaa;
        }
        .empty-state i { font-size: 48px; margin-bottom: 16px; display: block; }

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
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
            flex-wrap: wrap;
        }
        
        .pagination-link {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: var(--text-color-primary);
            background: var(--white);
            transition: all 0.3s ease;
            cursor: pointer;
            font-weight: 500;
        }
        
        .pagination-link:hover {
            background: #1a237e;
            color: white;
            border-color: #1a237e;
        }
        
        .pagination-current {
            padding: 8px 12px;
            border: 2px solid #1a237e;
            border-radius: 4px;
            background: #1a237e;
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
            font-size: 13px;
            color: #666;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .page-header, .stats-bar, .filtres, .content { padding-left: 16px; padding-right: 16px; }
            .eleve-right { display: none; }
        }
    </style>
</head>
<body>

<div class="page-header">
    <div>
        <h1><i class="fa-solid fa-list-check" style="margin-right:8px;"></i>Paiements échelonnés par élève</h1>
        <p>Suivi complet des versements de scolarité — <?= date('d/m/Y') ?></p>
    </div>
    <a href="paiement.php" class="btn-export">
        <i class="fa-solid fa-plus"></i> Nouveau paiement
    </a>
    <h4>
        <a href="index.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Retour au tableau de bord
        </a>
</h4>
</div>
<div class="stats-bar">
    <div class="stat-card">
        <div class="label">Total élèves</div>
        <div class="value"><?= number_format($stats['total_eleves']) ?></div>
    </div>
    <div class="stat-card vert">
        <div class="label">Total à payer</div>
        <div class="value"><?= number_format($stats['total_a_payer']) ?> <small style="font-size:13px;font-weight:400">FCFA</small></div>
    </div>
    <div class="stat-card orange">
        <div class="label">Total versé</div>
        <div class="value"><?= number_format($stats['total_verse']) ?> <small style="font-size:13px;font-weight:400">FCFA</small></div>
    </div>
    <div class="stat-card rouge">
        <div class="label">Reste à collecter</div>
        <div class="value"><?= number_format($stats['total_reste']) ?> <small style="font-size:13px;font-weight:400">FCFA</small></div>
    </div>
</div>

<!-- ── FILTRES ── -->
<form method="GET" class="filtres">
    <div>
        <label>Matricule</label>
        <input type="text" name="matricule" value="<?= htmlspecialchars($filtre_matricule) ?>" placeholder="Ex: 2024001">
    </div>
    <div>
        <label>Année scolaire</label>
        <select name="annee_id">
            <?php foreach ($annees as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $filtre_annee_id == $a['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($a['libelle']) ?> (<?= htmlspecialchars($a['statut']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Nom élève</label>
        <input type="text" name="nom" value="<?= htmlspecialchars($filtre_nom) ?>" placeholder="Ex: KOUASSI">
    </div>
    <div>
        <label>Niveau</label>
        <select name="niveau">
            <option value="">Tous les niveaux</option>
            <?php foreach ($niveaux as $n): ?>
                <option value="<?= $n ?>" <?= $filtre_niveau === $n ? 'selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Période</label>
        <select name="periode">
            <option value="">Toutes</option>
            <?php foreach ($periodes as $p): ?>
                <option value="<?= $p ?>" <?= $filtre_periode === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Date exacte</label>
        <input type="date" name="date" value="<?= htmlspecialchars($filtre_date) ?>">
    </div>
    <div>
        <label>Date début</label>
        <input type="date" name="date_debut" value="<?= htmlspecialchars($filtre_date_debut) ?>">
    </div>
    <div>
        <label>Date fin</label>
        <input type="date" name="date_fin" value="<?= htmlspecialchars($filtre_date_fin) ?>">
    </div>
    <button type="submit" class="btn-filtre">
        <i class="fa-solid fa-magnifying-glass"></i> Filtrer
    </button>
    <a href="liste_paiements.php" class="btn-reset">
        <i class="fa-solid fa-xmark"></i> Réinitialiser
    </a>
</form>

<!-- ── LISTE DES ÉLÈVES ── -->
<div class="content">

    <?php if (empty($eleves)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-inbox"></i>
            Aucun élève trouvé avec ces critères.
        </div>

    <?php else: ?>

        <!-- PAGINATION INFO -->
        <div class="pagination-info">
            Affichage de <?php echo ($offset + 1); ?> à <?php echo min($offset + $items_per_page, $total_eleves); ?> sur <?php echo $total_eleves; ?> élève(s)
            <?php if ($total_pages > 1): ?>
                | Page <?php echo $current_page; ?> sur <?php echo $total_pages; ?>
            <?php endif; ?>
        </div>

        <p style="font-size:13px;color:#666;margin-bottom:16px;">
            <?= count($eleves) ?> élève(s) affichée(s) — Cliquez sur une carte pour voir le détail des versements.
        </p>

        <?php foreach ($eleves as $i => $eleve):
            $pct     = $eleve['a_payer'] > 0 ? round(($eleve['verser'] / $eleve['a_payer']) * 100) : 0;
            $initiale = strtoupper(mb_substr($eleve['nom_prenom'], 0, 1));
            $detail  = $paiements_par_eleve[$eleve['id']];

            // Couleur barre selon avancement
            $fill_class = '';
            if ($pct < 30) $fill_class = 'danger';
            elseif ($pct < 70) $fill_class = 'warning';
        ?>
        <div class="eleve-card">

            <!-- En-tête cliquable -->
            <div class="eleve-header" onclick="toggleDetail('detail-<?= $i ?>', 'icon-<?= $i ?>')">
                <div class="eleve-info">
                    <div class="eleve-avatar"><?= $initiale ?></div>
                    <div>
                        <div class="eleve-nom"><?= htmlspecialchars($eleve['nom_prenom']) ?></div>
                        <div class="eleve-meta">
                            Matricule : <strong><?= htmlspecialchars($eleve['matricule']) ?></strong>
                            &nbsp;·&nbsp; Niveau : <strong><?= htmlspecialchars($eleve['niveau']) ?></strong>
                            <?php if ($eleve['statut']): ?>
                                &nbsp;·&nbsp; <?= htmlspecialchars($eleve['statut']) ?>
                            <?php endif; ?>
                            &nbsp;·&nbsp; <?= $eleve['nb_paiements'] ?> versement(s)
                            <?php if ($eleve['dernier_paiement']): ?>
                                &nbsp;·&nbsp; Dernier : <?= date('d/m/Y', strtotime($eleve['dernier_paiement'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="eleve-right">
                    <!-- Barre de progression -->
                    <div class="progress-wrap">
                        <div class="progress-label">
                            <span>Avancement</span>
                            <span><?= $pct ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill <?= $fill_class ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>

                    <!-- Badge statut -->
                    <?= badge_statut($eleve['reste'], $eleve['a_payer']) ?>

                    <!-- Icône toggle -->
                    <i class="fa-solid fa-chevron-down toggle-icon" id="icon-<?= $i ?>"></i>
                </div>
            </div>

            <!-- Détail des paiements (masqué par défaut) -->
            <div class="eleve-detail" id="detail-<?= $i ?>">

                <!-- Résumé financier -->
                <div class="resume-financier">
                    <div class="rf-item total">
                        <div>Scolarité totale</div>
                        <div class="rf-val"><?= number_format($eleve['a_payer']) ?> FCFA</div>
                    </div>
                    <div class="rf-item verse">
                        <div>Total versé</div>
                        <div class="rf-val"><?= number_format($eleve['verser']) ?> FCFA</div>
                    </div>
                    <div class="rf-item reste">
                        <div>Reste à payer</div>
                        <div class="rf-val"><?= number_format($eleve['reste']) ?> FCFA</div>
                    </div>
                </div>

                <!-- Tableau des versements -->
                <?php if (empty($detail)): ?>
                    <p class="aucun-paiement">
                        <i class="fa-solid fa-circle-info"></i> Aucun versement enregistré pour cet élève.
                    </p>
                <?php else: ?>
                    <table class="paiements-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Période</th>
                                <th>Montant versé</th>
                                <th>Mode</th>
                                <th>Date</th>
                                <th>Reçu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $cumul = 0;
                            foreach ($detail as $k => $p):
                                $cumul += $p['montant'];
                            ?>
                            <tr>
                                <td style="color:#aaa;font-size:12px;"><?= $k + 1 ?></td>
                                <td><span class="periode-pill"><?= htmlspecialchars($p['periode']) ?></span></td>
                                <td><strong><?= number_format($p['montant']) ?> FCFA</strong></td>
                                <td>
                                    <?php
                                    // Icône selon le mode de paiement
                                    $icones = [
                                        'Espèces'      => 'fa-money-bill-wave',
                                        'Mobile Money' => 'fa-mobile-screen-button',
                                        'Virement'     => 'fa-building-columns',
                                    ];
                                    $icone = $icones[$p['mode_paiement']] ?? 'fa-credit-card';
                                    ?>
                                    <i class="fa-solid <?= $icone ?>" style="margin-right:5px;color:#555;"></i>
                                    <?= htmlspecialchars($p['mode_paiement']) ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                                <td>
                                    <a href="recu_paiement.php?id=<?= intval($p['id']) ?>" target="_blank" style="color:#1a237e;text-decoration:none;">
                                        <i class="fa-solid fa-print"></i> Imprimer
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <!-- Ligne total -->
                            <tr class="recap-row">
                                <td colspan="2" style="text-align:right;padding-right:12px;">Total versé</td>
                                <td style="color:#2e7d32;"><?= number_format($cumul) ?> FCFA</td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                    </table>
                <?php endif; ?>

            </div><!-- /eleve-detail -->
        </div><!-- /eleve-card -->
        <?php endforeach; ?>

        <!-- PAGINATION NAVIGATION -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <?php echo getPaginationLinks($current_page, $total_pages); ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div><!-- /content -->

<script>
    // Affiche/masque le détail des paiements d'un élève
    function toggleDetail(detailId, iconId) {
        const detail = document.getElementById(detailId);
        const icon   = document.getElementById(iconId);

        detail.classList.toggle('open');
        icon.classList.toggle('open');
    }
</script>

</body>
</html>