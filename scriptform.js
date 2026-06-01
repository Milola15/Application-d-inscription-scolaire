const matricule = document.querySelector('[name="matricule"]');
const nomPrenom = document.getElementById('nom_prenom');
const reste = document.getElementById('reste');
const montant = document.getElementById('montant');
const btnPayer = document.getElementById('btnPayer');
const msg = document.getElementById('msg');

const niveau = document.getElementById('niveau');
const statut = document.getElementById('statut');
const periode = document.getElementById('periode');
const statutBox = document.getElementById('statut-box');

// Niveaux qui nécessitent un statut (collège/lycée)
const niveauxAvecStatut = ['6', '5', '4', '3', '2nde', '1ere', 'Tle'];

/* Gestion dynamique du champ Statut selon le niveau */
niveau.addEventListener('change', function() {
    const niveauValue = this.value;

    if (niveauxAvecStatut.includes(niveauValue)) {
        // Collège/Lycée : afficher et rendre obligatoire
        statutBox.classList.remove('hidden');
        statut.required = true;
    } else {
        // Primaire : masquer et désactiver
        statutBox.classList.add('hidden');
        statut.required = false;
        statut.value = ''; // Réinitialiser
    }

    // Recalculer le montant
    calculerMontant();
});

/* Vérifier matricule */
matricule.addEventListener('blur', () => {
    if (!matricule.value.trim()) return;

    fetch("geteleve.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `matricule=${encodeURIComponent(matricule.value)}`
    })
    .then(r => r.json())
    .then(data => {
        console.log('Réponse geteleve:', data); // DEBUG
        if (data.status === "ok") {
            nomPrenom.value = data.nom;
            reste.value = data.reste ? data.reste.toLocaleString() : '0';
            reste.dataset.resteValue = data.reste || 0; // Stocke la valeur numérique
            msg.textContent = "Élève trouvé";
            msg.style.color = "green";
            btnPayer.disabled = false;
        } else {
            nomPrenom.value = ""; reste.value = ""; reste.dataset.resteValue = 0;
            msg.textContent = " " + (data.message || "Matricule introuvable");
            msg.style.color = "red";
            btnPayer.disabled = true;
        }
    })
    .catch(err => {
        console.error('Erreur AJAX:', err);
        msg.textContent = " Erreur connexion";
        msg.style.color = "red";
    });
});


/* Calcul du montant */
function calculerMontant() {
    const niveauValue = niveau.value;
    const statutValue = statut.value;
    const periodeValue = periode.value;

    // Vérifier les champs requis
    if (!niveauValue || !periodeValue) {
        montant.value = "";
        return;
    }

    // Pour le primaire, pas besoin de statut
    const niveauxPrimaire = ['Maternelle', 'Cp1', 'Cp2', 'CE1', 'CE2', 'CM1', 'CM2'];
    
    if (niveauxPrimaire.includes(niveauValue)) {
        // Primaire : pas de statut nécessaire
        const params = `niveau=${encodeURIComponent(niveauValue)}&periode=${encodeURIComponent(periodeValue)}&statut=`;
        
        fetch("getMontant.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: params
        })
        .then(r => r.text())
        .then(m => {
            montant.value = m;
            verifierMontant(m);
        })
        .catch(err => console.error(err));
    } else {
        // Collège/Lycée : statut obligatoire
        if (!statutValue) {
            montant.value = "";
            msg.textContent = " Veuillez sélectionner le statut";
            msg.style.color = "orange";
            return;
        }

        const params = `niveau=${encodeURIComponent(niveauValue)}&statut=${encodeURIComponent(statutValue)}&periode=${encodeURIComponent(periodeValue)}`;
        
        fetch("getMontant.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: params
        })
        .then(r => r.text())
        .then(m => {
            montant.value = m;
            verifierMontant(m);
        })
        .catch(err => console.error(err));
    }
}

/* Vérifier que le montant ne dépasse pas le reste */
function verifierMontant(m) {
    const resteValue = parseInt(reste.dataset.resteValue) || 0; // Utilise data-attribut
    const montantValue = parseInt(m.replace(/[^\d]/g, '')) || 0; // Nettoie "12,345 FCFA"

    console.log('Reste:', resteValue, 'Montant:', montantValue); // DEBUG

    if (montantValue > resteValue) {
        msg.textContent = ` Montant (${montantValue}) > Reste (${resteValue})`;
        msg.style.color = "red"; btnPayer.disabled = true;
    } else if (montantValue === 0) {
        msg.textContent = " Montant invalide";
        msg.style.color = "red"; btnPayer.disabled = true;
    } else {
        msg.textContent = ` OK (${montantValue}/${resteValue})`;
        msg.style.color = "green"; btnPayer.disabled = false;
    }
}
/*  Événements */
niveau.addEventListener('change', calculerMontant);
statut.addEventListener('change', calculerMontant);
periode.addEventListener('change', calculerMontant);

// Initialisation au chargement
niveau.dispatchEvent(new Event('change'));
