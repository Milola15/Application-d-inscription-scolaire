<?php
require_once __DIR__ . '/auth.php';

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$matricule_prefill = htmlspecialchars($_GET['matricule'] ?? '');
$annee_prefill = intval($_GET['annee_id'] ?? 0);
$pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");
$annee_ouverte = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement scolarité</title>
    <link rel="stylesheet" href="paiement.css">
    <style>
        .input-box.hidden {
            display: none;
        }
        #msg {
            padding: 10px;
            margin: 15px 0;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
        }
        #msg.success {
            background-color: #d4edda;
            color: #155724;
        }
        #msg.error {
            background-color: #f8d7da;
            color: #721c24;
        }
        #msg.warning {
            background-color: #fff3cd;
            color: #856404;
        }
        .info-display {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #2196F3;
        }
        .info-display p {
            margin: 5px 0;
            font-size: 14px;
        }
        .info-display strong {
            color: #1976D2;
        }
    </style>
</head>
<body>

<div class="container">
    <p style="margin-bottom:12px;"><a href="dashboard_inscription.php" style="color:#667eea;text-decoration:none;font-weight:600;">&larr; Retour à l'accueil</a></p>
    <h2>Paiement de la scolarité</h2>
    <?php if ($annee_ouverte): ?>
        <p style="margin-bottom:10px;"><strong>Année en cours :</strong> <?= htmlspecialchars($annee_ouverte['libelle']) ?></p>
    <?php else: ?>
        <p style="margin-bottom:10px;color:#dc3545;"><strong>Aucune année scolaire ouverte :</strong> paiement bloqué.</p>
    <?php endif; ?>

    <form action="traitement_paiement.php" method="post" id="formPaiement">

        <div class="user-details">

            <!--  Recherche de l'élève -->
            <div class="input-box">
                <label>Matricule</label>
                <input type="text" name="matricule" id="matricule" required value="<?= $matricule_prefill ?>">
                <input type="hidden" name="annee_id" id="annee_id_hidden" value="<?= $annee_prefill ?>">
                <small>Entrez le matricule et appuyez sur Tab</small>
            </div>

            <!-- Info élève affiché après recherche-->
            <div id="info-eleve" class="info-display" style="display: none;">
                <p><strong>Nom & Prénom :</strong> <span id="nom_prenom"></span></p>
                <p><strong>Niveau :</strong> <span id="niveau_eleve"></span></p>
                <p><strong>Statut :</strong> <span id="statut_eleve"></span></p>
                <p><strong>Reste à payer :</strong> <span id="reste_a_payer"></span> FCFA</p>
            </div>

            <div class="input-box">
                <label>Niveau</label>
                <select name="niveau" id="niveau" required>
                    <option value="">-- Choisir --</option>
                    <optgroup label="Primaire">
                        <option value="Maternelle">Maternelle</option>
                        <option value="Cp1">CP1</option>
                        <option value="Cp2">CP2</option>
                        <option value="CE1">CE1</option>
                        <option value="CE2">CE2</option>
                        <option value="CM1">CM1</option>
                        <option value="CM2">CM2</option>
                    </optgroup>
                    <optgroup label="Collège">
                        <option value="6">6ème</option>
                        <option value="5">5ème</option>
                        <option value="4">4ème</option>
                        <option value="3">3ème</option>
                    </optgroup>
                    <optgroup label="Lycée">
                        <option value="2nde">2nde</option>
                        <option value="1ere">1ère</option>
                        <option value="Tle">Terminale</option>
                    </optgroup>
                </select>
            </div>

            <div class="input-box" id="statut-box">
                <label>Statut</label>
                <select name="statut" id="statut">
                    <option value="">-- Non applicable --</option>
                    <option value="Affecté">Affecté</option>
                    <option value="Non-Affecté">Non Affecté</option>
                </select>
            </div>

            <div class="input-box">
                <label>Période</label>
                <select name="periode" id="periode" required>
                    <option value="">-- Choisir --</option>
                    <option value="inscription">Inscription</option>
                    <option value="septembre">Septembre</option>
                    <option value="octobre">Octobre</option>
                    <option value="novembre">Novembre</option>
                    <option value="decembre">Décembre</option>
                </select>
            </div>
            <div class="input-box">
                <label>Montant versé (FCFA)</label>
                <input type="number" name="montant" id="montant_calcule" required min="0" step="1">
                <small>Saisissez le montant que l'élève verse</small>
            </div>
            <div class="input-box">
                <label>Mode de paiement</label>
                <select name="mode_paiement" required>
                    <option value="Espèces">Espèces</option>
                    <option value="Mobile Money">Mobile Money</option>
                    <option value="Virement">Virement</option>
                </select>
            </div>

            <div class="input-box">
                <label>Date de paiement</label>
                <input type="date" name="date_paiement" required>
            </div>

        </div>

        <div id="msg"></div>

        <button type="submit" id="btnPayer" <?= !$annee_ouverte ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>Valider le paiement</button>

    </form>
</div>

<script>
    const matricule = document.getElementById('matricule');
    const infoEleve = document.getElementById('info-eleve');
    const nomPrenom = document.getElementById('nom_prenom');
    const niveauEleve = document.getElementById('niveau_eleve');
    const statutEleve = document.getElementById('statut_eleve');
    const resteAPayer = document.getElementById('reste_a_payer');
    
    const niveau = document.getElementById('niveau');
    const statut = document.getElementById('statut');
    const periode = document.getElementById('periode');
    const montantInput = document.getElementById('montant_calcule');
    const statutBox = document.getElementById('statut-box');
    const btnPayer = document.getElementById('btnPayer');
    const msg = document.getElementById('msg');

    let eleveData = null;
    let rechercheTimeout = null;
    const niveauxPrimaire = ['Maternelle', 'Cp1', 'Cp2', 'CE1', 'CE2', 'CM1', 'CM2'];

    function rechercherEleveParMatricule(matriculeValue) {
        const valeur = matriculeValue.trim();
        if (!valeur) {
            infoEleve.style.display = 'none';
            eleveData = null;
            msg.textContent = '';
            msg.className = '';
            btnPayer.disabled = true;
            return;
        }

        

        fetch('geteleve.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `matricule=${encodeURIComponent(valeur)}`
        })

        .then(r => r.json())
        .then(data => {
            if (data.status === 'ok') {
                eleveData = data;
                nomPrenom.textContent = data.nom;
                niveauEleve.textContent = data.niveau;
                statutEleve.textContent = data.statut;
                resteAPayer.textContent = new Intl.NumberFormat('fr-FR').format(data.reste);
                infoEleve.style.display = 'block';
                
                // Pré-remplir le niveau et le statut
                niveau.value = data.niveau;
                statut.value = data.statut;
                
                // Déclencher le calcul
                niveau.dispatchEvent(new Event('change'));
                
                msg.textContent = 'Élève trouvé';
                msg.className = 'success';
                
                // Réactiver le bouton si c'était désactivé
                btnPayer.disabled = false;
            } else {
                infoEleve.style.display = 'none';
                msg.textContent = data.message || 'Matricule introuvable';
                msg.className = 'error';
                eleveData = null;
                btnPayer.disabled = true;
            }
        })
        .catch(err => {
            console.error('Erreur fetch:', err);
            msg.textContent = ' Erreur de connexion';
            msg.className = 'error';
        });
    }

    // Recherche automatique pendant la frappe (debounce)
    matricule.addEventListener('input', function() {
        clearTimeout(rechercheTimeout);
        const value = this.value.trim();

        if (!value) {
            rechercherEleveParMatricule('');
            return;
        }

        rechercheTimeout = setTimeout(() => {
            rechercherEleveParMatricule(value);
        }, 350);
    });

    // Garde le comportement au blur pour forcer une recherche immédiate
    matricule.addEventListener('blur', function() {
        clearTimeout(rechercheTimeout);
        rechercherEleveParMatricule(this.value);
    });

    //  Gestion du champ statut selon le niveau
    niveau.addEventListener('change', function() {
        const niveauValue = this.value;

        if (niveauxPrimaire.includes(niveauValue)) {
            statutBox.classList.add('hidden');
            statut.required = false;
            statut.value = '';
        } else {
            statutBox.classList.remove('hidden');
            statut.required = true;
        }

        calculerMontant();
    });

    //  Calcul du montant
    function calculerMontant() {
        const niveauValue = niveau.value;
        const statutValue = statut.value;
        const periodeValue = periode.value;

        if (!niveauValue || !periodeValue) {
            montantInput.value = '';
            return;
        }

        // Pour collège/lycée, le statut est obligatoire
        if (!niveauxPrimaire.includes(niveauValue) && !statutValue) {
            montantInput.value = '';
            msg.textContent = 'Veuillez sélectionner le statut';
            msg.className = 'warning';
            return;
        }

        const params = `niveau=${encodeURIComponent(niveauValue)}&statut=${encodeURIComponent(statutValue)}&periode=${encodeURIComponent(periodeValue)}`;

        fetch('getMontant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params
        })
        .then(r => r.text())
        .then(m => {
            montantInput.value = m;
            if (m > 0) {
                msg.textContent = `Montant à payer : ${new Intl.NumberFormat('fr-FR').format(m)} FCFA`;
                msg.className = 'success';
            } else {
                msg.textContent = ' Aucun tarif trouvé pour cette combinaison';
                msg.className = 'warning';
            }
        })
        .catch(err => {
            console.error('Erreur calcul:', err);
            msg.textContent = 'Montant valide pour cette période';
            msg.className = 'error';
        });
    }

    //  Vérifier le montant versé
    montantInput.addEventListener('input', function() {
        const montantCalculeValue = parseInt(montantInput.value) || 0;
        const montantVerseValue = parseInt(this.value) || 0;
        const reste = eleveData ? eleveData.reste : 0;

        if (montantVerseValue > reste) {
            msg.textContent = ` Le montant versé (${new Intl.NumberFormat('fr-FR').format(montantVerseValue)} FCFA) dépasse le reste à payer (${new Intl.NumberFormat('fr-FR').format(reste)} FCFA)`;
            msg.className = 'error';
            btnPayer.disabled = true;
        } else if (montantVerseValue > montantCalculeValue && montantCalculeValue > 0) {
            msg.textContent = `Le montant versé dépasse le montant calculé pour cette période`;
            msg.className = 'warning';
            btnPayer.disabled = false;
        } else if (montantVerseValue > 0) {
            msg.textContent = `Montant valide : ${new Intl.NumberFormat('fr-FR').format(montantVerseValue)} FCFA`;
            msg.className = 'success';
            btnPayer.disabled = false;
        }
    });

    //  Événements
    statut.addEventListener('change', calculerMontant);
    periode.addEventListener('change', calculerMontant);

    // Initialisation
    niveau.dispatchEvent(new Event('change'));
    const prefill = document.getElementById('matricule').value.trim();
if (prefill) {
    rechercherEleveParMatricule(prefill);
}

    //  MODIFICATION IMPORTANTE : Validation avant soumission
    document.getElementById('formPaiement').addEventListener('submit', function(e) {
        console.log('Formulaire soumis !'); // Pour debug
        
        // Vérifier si l'élève a été trouvé
        if (!eleveData) {
            e.preventDefault();
            msg.textContent = 'Veuillez d\'abord rechercher un élève valide avec le matricule';
            msg.className = 'error';
            btnPayer.disabled = true;
            window.scrollTo(0, 0);
            return false;
        }
        
        // Vérifier que le montant n'est pas vide
        const montant = parseInt(montantInput.value);
        if (!montant || montant <= 0) {
            e.preventDefault();
            msg.textContent = 'Veuillez entrer un montant valide';
            msg.className = 'error';
            return false;
        }
        
        // Vérifier que le montant ne dépasse pas le reste
        if (montant > eleveData.reste) {
            e.preventDefault();
            msg.textContent = 'Le montant dépasse le reste à payer';
            msg.className = 'error';
            return false;
        }
        
        console.log('Validation OK, soumission en cours...'); // Pour debug
        // Si tout est OK, on laisse le formulaire se soumettre normalement
        return true;
    });
</script>
</body>
</html>