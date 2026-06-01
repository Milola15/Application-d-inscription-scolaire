<?php
require_once __DIR__ . '/auth.php';

$host = 'localhost'; $dbname = 'nahaclan';
$username = 'root'; $password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'ouvrir') {
            $check = $pdo->query("SELECT COUNT(*) FROM annees_scolaires WHERE statut = 'ouverte'")->fetchColumn();
            $annee_non_terminee = $pdo->query("SELECT libelle, date_fin FROM annees_scolaires WHERE date_fin >= CURDATE() ORDER BY date_fin DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $libelle = trim($_POST['libelle'] ?? '');
            $date_debut = $_POST['date_debut'] ?? '';
            $date_fin = $_POST['date_fin'] ?? '';
            $doublon_libelle_stmt = $pdo->prepare("SELECT COUNT(*) FROM annees_scolaires WHERE libelle = ?");
            $doublon_libelle_stmt->execute([$libelle]);
            $doublon_libelle = (int)$doublon_libelle_stmt->fetchColumn();

            if ($check > 0) {
                $msg = ['type' => 'error', 'text' => 'Une année scolaire est déjà ouverte.'];
            } elseif ($libelle === '' || $date_debut === '' || $date_fin === '' || $date_debut >= $date_fin) {
                $msg = ['type' => 'error', 'text' => "Les dates sont invalides (la date de fin doit être après la date de début)."];
            } elseif ($doublon_libelle > 0) {
                $msg = ['type' => 'error', 'text' => "Le libellé $libelle existe déjà. Choisissez un libellé unique (ex: 2026-2027)."];
            } elseif ($annee_non_terminee) {
                $msg = [
                    'type' => 'error',
                    'text' => "Impossible d'ouvrir une nouvelle année : l'année " . $annee_non_terminee['libelle'] . " se termine le " . date('d/m/Y', strtotime($annee_non_terminee['date_fin'])) . "."
                ];
            } else {
                $stmt = $pdo->prepare("INSERT INTO annees_scolaires (libelle, date_debut, date_fin, statut) VALUES (?, ?, ?, 'ouverte')");
                $stmt->execute([$libelle, $date_debut, $date_fin]);
                $msg = ['type' => 'success', 'text' => 'Année scolaire ' . $libelle . ' ouverte.'];
            }
        }

        if ($_POST['action'] === 'fermer') {
            $id = intval($_POST['id']);
            $annee_a_fermer_stmt = $pdo->prepare("SELECT libelle, date_fin FROM annees_scolaires WHERE id = ?");
            $annee_a_fermer_stmt->execute([$id]);
            $annee_a_fermer = $annee_a_fermer_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$annee_a_fermer) {
                $msg = ['type' => 'error', 'text' => "Année scolaire introuvable."];
            } elseif (strtotime($annee_a_fermer['date_fin']) > strtotime(date('Y-m-d'))) {
                $msg = [
                    'type' => 'error',
                    'text' => "Clôture impossible : l'année " . $annee_a_fermer['libelle'] . " n'est pas terminée (fin le " . date('d/m/Y', strtotime($annee_a_fermer['date_fin'])) . ")."
                ];
            } else {
                $pdo->prepare("UPDATE annees_scolaires SET statut = 'fermée' WHERE id = ?")->execute([$id]);
                $msg = ['type' => 'success', 'text' => 'Année scolaire fermée avec succès.'];
            }
        }

        if ($_POST['action'] === 'supprimer_toutes') {
            try {
                $pdo->beginTransaction();
                $pdo->exec("DELETE FROM paiements");
                $pdo->exec("DELETE FROM eleves");
                $pdo->exec("DELETE FROM annees_scolaires");
                $pdo->commit();
                $msg = ['type' => 'success', 'text' => "Toutes les années scolaires ont été supprimées. Vous pouvez recommencer les enregistrements."];
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $msg = ['type' => 'error', 'text' => "Échec de suppression globale : " . $e->getMessage()];
            }
        }
    }

    $pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");
    $annees = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC")->fetchAll(PDO::FETCH_ASSOC);
    $annee_ouverte = $pdo->query("SELECT * FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $annee_non_terminee = $pdo->query("SELECT libelle, date_fin FROM annees_scolaires WHERE date_fin >= CURDATE() ORDER BY date_fin DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Années Scolaires</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="styles_annes.css">
</head>
<body>

<div class="dashboard-container">
    <div class="main-container">
        
        <header class="header-section">
            <h1 class="main-title">Gestion des Années Scolaires</h1>
            <a href="index.php" class="btn-back">
                <span class="material-icons-sharp">arrow_back</span>
                Retour au tableau de bord
            </a>
        </header>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>">
                <span class="material-icons-sharp">
                    <?= $msg['type'] === 'success' ? 'check_circle' : 'report_problem' ?>
                </span>
                <?= $msg['text'] ?>
            </div>
        <?php endif; ?>

        <section class="as-card card-active">
            <div class="card-header">
                <span class="material-icons-sharp icon-box">event_available</span>
                <h2>Année scolaire en cours</h2>
            </div>
            
            <?php if ($annee_ouverte): ?>
                <div class="active-year-content">
                    <div class="year-info">
                        <h3><?= htmlspecialchars($annee_ouverte['libelle']) ?></h3>
                        <span class="badge badge-ouverte">En cours</span>
                        <p class="dates">
                            Du <?= date('d/m/Y', strtotime($annee_ouverte['date_debut'])) ?> 
                            au <?= date('d/m/Y', strtotime($annee_ouverte['date_fin'])) ?>
                        </p>
                    </div>
                    <form method="POST" onsubmit="return confirm('Fermer définitivement cette année scolaire ?')">
                        <input type="hidden" name="action" value="fermer">
                        <input type="hidden" name="id" value="<?= $annee_ouverte['id'] ?>">
                        <button type="submit" class="btn-fermer">
                            <span class="material-icons-sharp">lock</span> Clôturer la session
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="material-icons-sharp">history_edu</span>
                    <p>Aucune année scolaire n'est actuellement ouverte.</p>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!$annee_ouverte && !$annee_non_terminee): ?>
        <section class="as-card">
            <div class="card-header">
                <span class="material-icons-sharp icon-box color-primary">add_circle_outline</span>
                <h2>Ouvrir une nouvelle année</h2>
            </div>
            <form method="POST" class="form-grid">
                <input type="hidden" name="action" value="ouvrir">
                <div class="form-group">
                    <label>Libellé</label>
                    <input type="text" name="libelle" placeholder="Ex: 2025-2026" required pattern="\d{4}-\d{4}">
                </div>
                <div class="form-group">
                    <label>Date de début</label>
                    <input type="date" name="date_debut" required>
                </div>
                <div class="form-group">
                    <label>Date de fin</label>
                    <input type="date" name="date_fin" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-ouvrir">
                        <span class="material-icons-sharp">lock_open</span> Ouvrir l'année
                    </button>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if (!$annee_ouverte && $annee_non_terminee): ?>
        <section class="as-card">
            <div class="empty-state">
                <span class="material-icons-sharp">warning</span>
                <p>
                    Ouverture bloquée : l'année
                    <strong><?= htmlspecialchars($annee_non_terminee['libelle']) ?></strong>
                    n'est pas encore terminée (fin le <?= date('d/m/Y', strtotime($annee_non_terminee['date_fin'])) ?>).
                </p>
            </div>
        </section>
        <?php endif; ?>

        <section class="as-card">
            <div class="card-header">
                <span class="material-icons-sharp icon-box">history</span>
                <h2>Historique des années</h2>
            </div>
            <form method="POST" onsubmit="return confirm('Cette action va supprimer toutes les années, tous les élèves et tous les paiements. Continuer ?')" style="margin: 0 0 12px 0;">
                <input type="hidden" name="action" value="supprimer_toutes">
                <button type="submit" class="btn-fermer">
                    <span class="material-icons-sharp">delete_forever</span> Supprimer toutes les années enregistrées
                </button>
            </form>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Année</th>
                            <th>Début</th>
                            <th>Fin</th>
                            <th>Statut</th>
                            <th>Élèves</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($annees as $a): 
                            $nb = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE annee_scolaire_id = ?");
                            $nb->execute([$a['id']]);
                            $count = $nb->fetchColumn();
                        ?>
                        <tr>
                            <td>
                                <strong>
                                    <a href="index.php?annee_id=<?= intval($a['id']) ?>" style="text-decoration:none;color:inherit;">
                                        <?= htmlspecialchars($a['libelle']) ?>
                                    </a>
                                </strong>
                            </td>
                            <td><?= date('d/m/Y', strtotime($a['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($a['date_fin'])) ?></td>
                            <td>
                                <span class="badge <?= $a['statut'] === 'ouverte' ? 'badge-ouverte' : 'badge-fermee' ?>">
                                    <?= ucfirst($a['statut']) ?>
                                </span>
                            </td>
                            <td class="text-muted"><?= $count ?> élève(s)</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

</body>
</html>