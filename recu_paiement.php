<?php
require_once __DIR__ . '/auth.php';
require(__DIR__ . '/fpdf/fpdf.php');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$id = intval($_GET['id'] ?? 0);
if (!$id) die("ID de paiement manquant.");

// Récupérer les infos du paiement + élève
$stmt = $pdo->prepare("
    SELECT 
        p.id, p.matricule, p.niveau, p.statut, p.periode,
        p.montant, p.mode_paiement,
        p.date_paiement, p.created_at,
        e.nom_prenom, e.telephone, e.sexe, e.classe,
        e.a_payer, e.verser,
        (e.a_payer - e.verser) AS reste
    FROM paiements p
    JOIN eleves e ON e.id = p.eleve_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) die("Paiement introuvable.");

$reste = $data['reste'];

// Classe PDF personnalisée 
class RecuPDF extends FPDF {

    function Header() {
        // Logo (décommentez si vous avez un logo)
        // $this->Image('logo.png', 10, 8, 40);

        // En-tête école
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(25, 118, 210); 
        $this->Cell(0, 10, iconv('UTF-8', 'ISO-8859-1', 'NAHACLAN - Paiement Scolarité'), 0, 1, 'C');

        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 6, iconv('UTF-8', 'ISO-8859-1', 'Reçu de paiement officiel'), 0, 1, 'C');

        // Ligne de séparation
        $this->SetDrawColor(25, 118, 210);
        $this->SetLineWidth(0.8);
        $this->Line(10, 30, 200, 30);
        $this->Ln(8);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, iconv('UTF-8', 'ISO-8859-1', 'Document généré le ' . date('d/m/Y à H:i')), 0, 0, 'C');
    }

    function LigneInfo($label, $valeur, $couleur = false) {
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(70, 9, iconv('UTF-8', 'ISO-8859-1', $label), 0, 0);

        $this->SetFont('Arial', '', 11);
        if ($couleur) {
            $this->SetTextColor($couleur[0], $couleur[1], $couleur[2]);
        } else {
            $this->SetTextColor(30, 30, 30);
        }
        $this->Cell(0, 9, iconv('UTF-8', 'ISO-8859-1', $valeur), 0, 1);
        $this->SetTextColor(30, 30, 30);
    }

    function Titre($texte) {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(227, 242, 253);
        $this->SetTextColor(25, 118, 210);
        $this->Cell(0, 9, iconv('UTF-8', 'ISO-8859-1', '  ' . $texte), 0, 1, 'L', true);
        $this->Ln(3);
    }
}

//Génération du PDF 
$pdf = new RecuPDF();
$pdf->AddPage();
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(true, 20);

// Numéro de reçu
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(150, 150, 150);
$pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1', 'N° Reçu : REC-' . str_pad($id, 5, '0', STR_PAD_LEFT)), 0, 1, 'R');
$pdf->Ln(3);

//  Bloc Élève 
$pdf->Titre('Informations de l\'élève');
$pdf->LigneInfo('Nom & Prénom', $data['nom_prenom']);
$pdf->LigneInfo('Matricule :', $data['matricule']);
$pdf->LigneInfo('Niveau :', $data['niveau']);
if (!empty($data['statut'])) {
    $pdf->LigneInfo('Statut :', $data['statut']);
}
$pdf->Ln(5);

// Bloc Paiement 
$pdf->Titre('Détails du paiement');
$pdf->LigneInfo('Période :', ucfirst($data['periode']));
$pdf->LigneInfo('Mode de paiement :', $data['mode_paiement']);
$pdf->LigneInfo('Date de paiement :', date('d/m/Y', strtotime($data['date_paiement'])));
$pdf->Ln(5);

// Bloc Montants 
$pdf->Titre('Récapitulatif financier');
$pdf->LigneInfo('Montant versé :', number_format($data['montant'], 0, ',', ' ') . ' FCFA', [46, 125, 50]);
$pdf->LigneInfo('Total à payer :', number_format($data['a_payer'], 0, ',', ' ') . ' FCFA');
$pdf->LigneInfo('Reste à payer :', number_format($reste, 0, ',', ' ') . ' FCFA',
    $reste <= 0 ? [46, 125, 50] : [198, 40, 40]
);
$pdf->Ln(10);

//  Cachet / Signature 
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.3);
$pdf->Line(15, $pdf->GetY(), 95, $pdf->GetY());
$pdf->Line(115, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(2);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(150, 150, 150);
$pdf->Cell(95, 6, iconv('UTF-8', 'ISO-8859-1', 'Signature du responsable'), 0, 0, 'C');
$pdf->Cell(95, 6, iconv('UTF-8', 'ISO-8859-1', 'Cachet de l\'établissement'), 0, 1, 'C');

//  Sortie  afficher dans le navigateur 
$pdf->Output('I', 'recu_paiement_' . $id . '.pdf');
?>