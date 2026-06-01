<?php
// Récupère toutes les années scolaires pour le sélecteur
function getAnneeSelector(PDO $pdo, int $annee_selectionnee_id): array {
    $stmt = $pdo->query("SELECT id, libelle, statut FROM annees_scolaires ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAnneeSelectionnee(PDO $pdo): array {
    // Priorité : paramètre GET > année ouverte
    $annees = $pdo->query("SELECT id, libelle, statut FROM annees_scolaires ORDER BY id DESC")
                  ->fetchAll(PDO::FETCH_ASSOC);
    
    $annee_id = isset($_GET['annee_id']) ? intval($_GET['annee_id']) : 0;
    
    if ($annee_id > 0) {
        foreach ($annees as $a) {
            if ($a['id'] === $annee_id) {
                return [
                    'annee'            => $a,
                    'annee_id'         => $a['id'],
                    'mode_lecture_seule' => $a['statut'] !== 'ouverte',
                    'toutes_annees'    => $annees
                ];
            }
        }
    }
    
    // Fallback : année ouverte
    foreach ($annees as $a) {
        if ($a['statut'] === 'ouverte') {
            return [
                'annee'              => $a,
                'annee_id'           => $a['id'],
                'mode_lecture_seule' => false,
                'toutes_annees'      => $annees
            ];
        }
    }
    
    return [
        'annee'              => null,
        'annee_id'           => 0,
        'mode_lecture_seule' => true,
        'toutes_annees'      => $annees
    ];
}
?>