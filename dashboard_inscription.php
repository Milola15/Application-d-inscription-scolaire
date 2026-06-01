<?php
require_once __DIR__ . '/auth.php';

$host = 'localhost';
$dbname = 'nahaclan';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");

    $annee_ouverte = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $annee_ouverte_id = $annee_ouverte['id'] ?? null;
    $actions_bloquees = !$annee_ouverte_id;
} catch (PDOException $e) {
    die('Erreur de connexion : ' . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil — Inscription &amp; Paiement | GPS Nahaclan</title>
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
        .main-topbar .right-actions,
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
        .main-topbar .profile-info { text-align: right; line-height: 1.1; }
        .main-topbar .profile-info p,
        .main-topbar .profile-info small { margin: 0; }
        .main-topbar .profile-image {
            width: 34px;
            height: 34px;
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
        .main-title { margin: 0 0 1rem 0; }
        .annee-banner {
            background: var(--white);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 1.5rem;
            box-shadow: var(--box-shadow-card);
            border-left: 4px solid var(--cyan);
        }
        .annee-banner.alert {
            border-left-color: #dc3545;
            background: #fff5f5;
        }
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: .5rem;
        }
        .action-card {
            background: var(--white);
            border-radius: var(--border-raduis-card);
            box-shadow: var(--box-shadow-card);
            padding: 2rem;
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            display: block;
            color: inherit;
        }
        .action-card:hover:not(.disabled) {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px var(--desaturate-fuscha);
        }
        .action-card.disabled {
            opacity: 0.55;
            pointer-events: none;
            cursor: not-allowed;
        }
        .action-card .icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .action-card.inscription .icon-wrap {
            background: var(--desaturate-cyan);
            color: var(--cyan);
        }
        .action-card.paiement .icon-wrap {
            background: var(--desaturate-fuscha);
            color: var(--fuscha);
        }
        .action-card .icon-wrap span {
            font-size: 36px;
        }
        .action-card h2 {
            font-size: 1.35rem;
            margin-bottom: .5rem;
            color: var(--text-color-primary);
        }
        .action-card p {
            color: var(--text-color-secondary);
            font-size: 14px;
            line-height: 1.5;
        }
        .admin-link {
            margin-top: 2rem;
            font-size: 13px;
            color: var(--text-color-third);
        }
        .admin-link a {
            color: var(--fuscha);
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
                    <li class="item active">
                        <a href="dashboard_inscription.php" class="item">
                            <span class="material-icons-sharp">home</span>
                            <span>Accueil</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="<?= $actions_bloquees ? '#' : 'Formulaire2.php' ?>" class="item"
                           <?= $actions_bloquees ? 'style="pointer-events:none;opacity:0.5;"' : '' ?>>
                            <span class="material-icons-sharp">person_add</span>
                            <span>Inscrire un élève</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="<?= $actions_bloquees ? '#' : 'paiement.php' ?>" class="item"
                           <?= $actions_bloquees ? 'style="pointer-events:none;opacity:0.5;"' : '' ?>>
                            <span class="material-icons-sharp">payment</span>
                            <span>Enregistrer un paiement</span>
                        </a>
                    </li>
                    <li class="item">
                        <a href="deconnexion.php" class="item">
                            <span class="material-icons-sharp">logout</span>
                            <span>Déconnexion</span>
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
                            <small class="text-fuscha">Inscription &amp; paiement</small>
                        </div>
                        <div class="profile-image">
                            <img src="admin-removebg-preview.png" alt="Photo" width="100%">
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

            <h1 class="main-title">Espace inscription &amp; paiement</h1>

            <?php if ($annee_ouverte): ?>
                <div class="annee-banner">
                    <strong>Année scolaire en cours :</strong>
                    <?= htmlspecialchars($annee_ouverte['libelle']) ?>
                </div>
            <?php else: ?>
                <div class="annee-banner alert">
                    <strong>Aucune année scolaire ouverte.</strong>
                    L'inscription et les paiements sont indisponibles. Contactez l'administrateur pour ouvrir une année.
                </div>
            <?php endif; ?>

            <div class="action-grid">
                <a href="<?= $actions_bloquees ? '#' : 'Formulaire2.php' ?>"
                   class="action-card inscription<?= $actions_bloquees ? ' disabled' : '' ?>">
                    <div class="icon-wrap">
                        <span class="material-icons-sharp">person_add</span>
                    </div>
                    <h2>Inscrire un élève</h2>
                    <p>Enregistrer une nouvelle inscription pour l'année en cours.</p>
                </a>

                <a href="<?= $actions_bloquees ? '#' : 'paiement.php' ?>"
                   class="action-card paiement<?= $actions_bloquees ? ' disabled' : '' ?>">
                    <div class="icon-wrap">
                        <span class="material-icons-sharp">payments</span>
                    </div>
                    <h2>Enregistrer un paiement</h2>
                    <p>Saisir un paiement de scolarité pour un élève inscrit.</p>
                </a>
            </div>

            <p class="admin-link">
                Accès complet (statistiques, listes) :
                <a href="index.php">Tableau de bord administrateur</a>
            </p>
        </div>
    </div>
    <script src="script2.js"></script>
</body>
</html>
