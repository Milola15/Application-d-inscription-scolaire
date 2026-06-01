<?php
require_once __DIR__ . '/auth.php';

$pdo = new PDO(
    "mysql:host=localhost;dbname=nahaclan;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Fermeture automatique des années dépassées
$pdo->exec("UPDATE annees_scolaires SET statut = 'fermée' WHERE date_fin < CURDATE() AND statut = 'ouverte'");

// Récupérer l'année scolaire ouverte
$annee_ouverte = $pdo->query("SELECT * FROM annees_scolaires WHERE statut = 'ouverte' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription Étudiant</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="Form2.css">
    <style>
        .input-box.hidden { display: none; }
        .helper-box {
            background: #fff8e1;
            border-left: 4px solid #ff9800;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="container">
    <p style="margin-bottom:12px;"><a href="dashboard_inscription.php" style="color:#667eea;text-decoration:none;font-weight:600;">&larr; Retour à l'accueil</a></p>
    <div class="title">Inscription élève</div>

    <form action="traitementinscription.php" method="post">

        <?php if ($annee_ouverte): ?>
            <input type="hidden" name="annee_scolaire_id" value="<?= $annee_ouverte['id'] ?>">
        <?php endif; ?>

        <!--  Année scolaire affichée UNE SEULE FOIS ici -->
        <div class="input-box" style="background:#e3f2fd; border-left:4px solid #2196F3; padding:12px; border-radius:8px; margin-bottom:16px;">
            <span class="details">Année scolaire</span>
            <?php if ($annee_ouverte): ?>
                <input type="text" value="<?= htmlspecialchars($annee_ouverte['libelle']) ?>" readonly
                       style="background:#f0f0f0; cursor:not-allowed; font-weight:bold;">
            <?php else: ?>
                <input type="text" value="Aucune année ouverte" readonly style="background:#fdd; color:red;">
                <small style="color:red;">Contactez l'administrateur pour ouvrir une année scolaire.</small>
            <?php endif; ?>
        </div>

        <div class="user-details">

            <div class="input-box">
                <span class="details">Matricule</span>
                <input type="text" name="matricule" id="matricule" required>
                <small>Entrez le matricule d'un ancien élève puis sortez du champ pour préremplir.</small>
            </div>
            <div id="ancien-eleve-msg" class="helper-box" style="display:none;"></div>

            <div class="input-box">
                <span class="details">Nom</span>
                <input type="text" name="nom" id="nom" required>
            </div>

            <div class="input-box">
                <span class="details">Prénom</span>
                <input type="text" name="prenom" id="prenom" required>
            </div>

            <div class="input-box">
                <span class="details">Date de naissance</span>
                <input type="date" name="date_naissance" id="date_naissance" required>
            </div>

            <div class="input-box">
                <span class="details">Sexe</span>
                <select name="sexe" id="sexe" required>
                    <option value="">-- Choisir --</option>
                    <option value="F">F</option>
                    <option value="M">M</option>
                </select>
            </div>

            <div class="input-box">
                <span class="details">Numéro Téléphone</span>
                <input type="tel" name="telephone" id="telephone" required>
            </div>

            <div class="input-box">
                <span class="details">Niveau</span>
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
                <span class="details">Statut <small>(uniquement pour collège/lycée)</small></span>
                <select name="statut" id="statut">
                    <option value="">-- Non applicable --</option>
                    <option value="Affecté">Affecté</option>
                    <option value="Non-Affecté">Non Affecté</option>
                </select>
            </div>

            <!-- Classe : select uniquement -->
<div class="input-box">
    <span class="details">Classe</span>
    <select id="class_id" name="class_id">
        <option value="">-- Choisir d'abord un niveau --</option>
    </select>
    <input type="hidden" name="filiere" id="filiere">
    <input type="hidden" name="class_id_hidden" id="class_id_hidden" value="">
    <small id="classe-hint" style="color:#888;">Choisissez d'abord un niveau pour voir les classes disponibles.</small>
</div>

        </div>

        <div>
            <button type="submit" <?= !$annee_ouverte ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                Inscrire l'élève
            </button>
        </div>

    </form>
</div>

<script>
    const matriculeInput     = document.getElementById('matricule');
    const nomInput           = document.getElementById('nom');
    const prenomInput        = document.getElementById('prenom');
    const dateNaissanceInput = document.getElementById('date_naissance');
    const sexeInput          = document.getElementById('sexe');
    const telephoneInput     = document.getElementById('telephone');
    const niveauInput        = document.getElementById('niveau');
    const statutInput        = document.getElementById('statut');
    const classIdInput       = document.getElementById('class_id');
    const filiereInput       = document.getElementById('filiere');
    const classIdHidden      = document.getElementById('class_id_hidden');
    const infoBox            = document.getElementById('ancien-eleve-msg');
    const classeHint         = document.getElementById('classe-hint');

    function updateFiliere() {
        const sel = classIdInput.options[classIdInput.selectedIndex];
        filiereInput.value  = (sel && sel.value) ? sel.textContent.trim() : '';
        classIdHidden.value = (sel && sel.value) ? sel.value : '';
    }
    

    function showInfo(message, ok) {
        infoBox.style.display = 'block';
        infoBox.textContent = message;
        infoBox.style.borderLeftColor = ok ? '#4caf50' : '#ff9800';
        infoBox.style.background = ok ? '#e8f5e9' : '#fff8e1';
    }

    function loadClasses(niveau, preselectName = '') {
        classIdInput.innerHTML = '<option value="">-- Chargement... --</option>';
        filiereInput.value = '';
        classIdHidden.value = '';

        if (!niveau) {
            classIdInput.innerHTML = '<option value="">-- Choisir d\'abord un niveau --</option>';
            return;
        }

        fetch('get_classes.php?niveau=' + encodeURIComponent(niveau))
            .then(async (r) => {
                const text = await r.text();
                try {
                    return JSON.parse(text);
                } catch (_) {
                    throw new Error('Réponse invalide de get_classes.php: ' + text.slice(0, 180));
                }
            })
            .then(data => {
                if (!data || data.status !== 'ok') {
                    classIdInput.innerHTML = '<option value="">-- Erreur chargement classes --</option>';
                    classeHint.textContent = data && data.message ? data.message : 'Erreur côté serveur.';
                    classeHint.style.color = '#c62828';
                    return;
                }

                if (!Array.isArray(data.classes) || !data.classes.length) {
                    classIdInput.innerHTML = '<option value="">-- Aucune classe disponible --</option>';
                    classeHint.textContent = 'Aucune classe enregistrée pour ce niveau.';
                    classeHint.style.color = '#e65100';
                    return;
                }
                classIdInput.innerHTML = '<option value="">-- Choisir une classe --</option>';
                data.classes.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.nom;
                    if (
                        preselectName &&
                        c.nom &&
                        c.nom.trim().toLowerCase() === preselectName.trim().toLowerCase()
                    ) {
                        opt.selected = true;
                    }
                    classIdInput.appendChild(opt);
                });
                classeHint.textContent = 'Choisissez une classe dans la liste.';
                classeHint.style.color = '#888';
                updateFiliere();
            })
            .catch((err) => {
                console.error(err);
                classIdInput.innerHTML = '<option value="">-- Erreur de chargement --</option>';
                classeHint.textContent = err && err.message ? err.message : 'Erreur réseau.';
                classeHint.style.color = '#c62828';
            });
    }

    niveauInput.addEventListener('change', function () {
        loadClasses(this.value);
    });

    classIdInput.addEventListener('change', updateFiliere);

    // Validation avant envoi
    document.querySelector('form').addEventListener('submit', function (e) {
        if (!filiereInput.value.trim()) {
            e.preventDefault();
            alert('Veuillez sélectionner une classe.');
            return false;
        }
        if (classIdHidden.value) {
            classIdInput.value = classIdHidden.value;
        }
    });

// FONCTION DE RECHERCHE 
    function rechercherAncienEleve(m) {
        fetch('get_ancien_eleve.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'matricule=' + encodeURIComponent(m)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'ok') {
                nomInput.value           = data.nom || '';
                prenomInput.value        = data.prenom || '';
                dateNaissanceInput.value = data.date_naissance || '';
                sexeInput.value          = data.sexe || '';
                telephoneInput.value     = data.telephone || '';
                niveauInput.value        = data.niveau || '';
                statutInput.value        = (data.statut === 'Affecté' || data.statut === 'Non-Affecté') ? data.statut : '';
                loadClasses(data.niveau || '', data.classe || '');
                showInfo('Ancien élève retrouvé. Données préremplies, renseignez la nouvelle classe puis validez.', true);
                document.querySelector('button[type="submit"]').disabled = false;
                document.querySelector('button[type="submit"]').style.opacity = '1';
                document.querySelector('button[type="submit"]').style.cursor = 'pointer';

            } else if (data.status === 'dette') {
                infoBox.style.display = 'block';
                infoBox.style.background = '#fdd';
                infoBox.style.borderLeftColor = '#dc3545';
                infoBox.innerHTML = `
                    <strong>⛔ Inscription impossible</strong><br>
                    ${data.message}<br><br>
                    <a href="paiement.php" style="color:#dc3545;font-weight:bold;text-decoration:underline;">
                        → Cliquez ici pour régulariser le paiement
                    </a>
                `;
                nomInput.value = prenomInput.value = telephoneInput.value = '';
                dateNaissanceInput.value = '';
                sexeInput.value = niveauInput.value = statutInput.value = '';
                document.querySelector('button[type="submit"]').disabled = true;
                document.querySelector('button[type="submit"]').style.opacity = '0.5';
                document.querySelector('button[type="submit"]').style.cursor = 'not-allowed';

            } else if (data.status === 'not_found') {
                showInfo('Nouveau élève. Veuillez remplir le formulaire manuellement.', false);
                document.querySelector('button[type="submit"]').disabled = false;
                document.querySelector('button[type="submit"]').style.opacity = '1';
                document.querySelector('button[type="submit"]').style.cursor = 'pointer';

            } else {
                showInfo('Erreur lors de la recherche.', false);
            }
        })
        .catch(() => showInfo("Erreur de connexion.", false));
    }

    // Recherche au blur (quand on quitte le champ)
    matriculeInput.addEventListener('blur', function () {
        const m = this.value.trim();
        if (!m) { infoBox.style.display = 'none'; return; }
        rechercherAncienEleve(m);
    });

    // Recherche simultanée pendant la frappe (debounce 500ms)
    let rechercheTimeout = null;
    matriculeInput.addEventListener('input', function () {
        clearTimeout(rechercheTimeout);
        const m = this.value.trim();
        if (!m) {
            infoBox.style.display = 'none';
            document.querySelector('button[type="submit"]').disabled = false;
            document.querySelector('button[type="submit"]').style.opacity = '1';
            return;
        }
        rechercheTimeout = setTimeout(() => rechercherAncienEleve(m), 500);
    });
</script>
</body>
</html>