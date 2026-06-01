// SIDEBAR MOBILE 
const menuBtn = document.querySelector('.toggle-menu-btn');
const sidebar = document.querySelector('.main-sidebar');
const closeBtn = document.querySelector('#closesidebar');

// Créer l'overlay pour le sidebar mobile
const overlay = document.createElement('div');
overlay.className = 'sidebar-overlay';
document.body.appendChild(overlay);

// Ouvrir le sidebar
if (menuBtn) {
    menuBtn.addEventListener('click', () => {
        sidebar.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // Empêcher le scroll
    });
}

// Fermer le sidebar avec le bouton close
if (closeBtn) {
    closeBtn.addEventListener('click', () => {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = ''; // Réactiver le scroll
    });
}

// Fermer le sidebar en cliquant sur l'overlay
overlay.addEventListener('click', () => {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
    document.body.style.overflow = '';
});

//  DARK MODE / LIGHT MODE 
const themeToggle = document.querySelector('.toggle-theme');
const lightModeBtn = themeToggle.querySelector('span:first-child');
const darkModeBtn = themeToggle.querySelector('span:last-child');

// Vérifier le thème sauvegardé dans localStorage
const currentTheme = localStorage.getItem('theme') || 'light';

// Appliquer le thème au chargement de la page
if (currentTheme === 'dark') {
    document.body.classList.add('dark-mode');
    lightModeBtn.classList.remove('active');
    darkModeBtn.classList.add('active');
} else {
    document.body.classList.remove('dark-mode');
    lightModeBtn.classList.add('active');
    darkModeBtn.classList.remove('active');
}

// Fonction pour activer le mode Light
lightModeBtn.addEventListener('click', () => {
    document.body.classList.remove('dark-mode');
    lightModeBtn.classList.add('active');
    darkModeBtn.classList.remove('active');
    localStorage.setItem('theme', 'light');
});

// Fonction pour activer le mode Dark
darkModeBtn.addEventListener('click', () => {
    document.body.classList.add('dark-mode');
    darkModeBtn.classList.add('active');
    lightModeBtn.classList.remove('active');
    localStorage.setItem('theme', 'dark');
});

//  ANIMATION DES CERCLES (PROGRESS) 

window.addEventListener('load', () => {
    const circles = document.querySelectorAll('.card-body svg circle');
    
    circles.forEach((circle, index) => {
        // Valeurs de progression (vous pouvez les ajuster)
        const progressValues = [170, 140, 200]; // stroke-dashoffset values
        
        setTimeout(() => {
            circle.style.strokeDashoffset = progressValues[index];
        }, 300 * (index + 1));
    });
});

// = NAVIGATION ACTIVE 
const navLinks = document.querySelectorAll('.list-items .item a');

navLinks.forEach(link => {
    link.addEventListener('click', function(e) {
        // Retirer la classe active de tous les liens
        navLinks.forEach(nav => nav.classList.remove('active'));
        
        // Ajouter la classe active au lien cliqué
        this.classList.add('active');
        
        // Fermer le sidebar sur mobile après un clic
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
});

// Fermer automatiquement le sidebar si on redimensionne vers desktop
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }
});

// AFFICHAGE DE L'HEURE RÉELLE 
function updateTime() {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const timeString = `${hours}:${minutes}`;
    
    // Si vous avez un élément pour afficher l'heure
    const timeElement = document.querySelector('.current-time');
    if (timeElement) {
        timeElement.textContent = timeString;
    }
}

// Mettre à jour l'heure chaque minute
setInterval(updateTime, 60000);
updateTime(); // Appel initial

console.log('Dashboard JavaScript loaded successfully! ');
//  AFFICHAGE DATE/HEURE TOPBAR 
function updateDateTimeTopbar() {
    const target = document.querySelector('.topbar-datetime');
    if (!target) return;
    const now = new Date();
    const dateString = now.toLocaleDateString('fr-FR', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    const timeString = now.toLocaleTimeString('fr-FR', { hour12: false });
    target.textContent = `${dateString} - ${timeString}`;
}

setInterval(updateDateTimeTopbar, 1000);
updateDateTimeTopbar();