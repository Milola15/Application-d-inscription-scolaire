function fermerModal() {
    const modal = document.getElementById('errorModal');
    if (modal) {
        modal.classList.remove('show');
    }
}

// Fermer en cliquant sur le fond sombre
document.addEventListener('click', function(e) {
    const modal = document.getElementById('errorModal');
    if (modal && e.target === modal) {
        fermerModal();
    }
});

// Fermer avec la touche Échap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        fermerModal();
    }
});