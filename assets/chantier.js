const BADGE_CLASSES = {
    'Terminé': 'bg-success',
    'En cours': 'bg-primary',
    'En attente': 'bg-warning text-dark',
};

// Action du bouton selon le statut affiché : un chantier rouvert repart « En cours ».
const ACTIONS = {
    'Terminé': { cible: 'En cours', libelle: 'Rouvrir le chantier', classe: 'btn-outline-secondary' },
    'En cours': { cible: 'Terminé', libelle: 'Marquer comme terminé', classe: 'btn-primary' },
    'En attente': { cible: 'Terminé', libelle: 'Marquer comme terminé', classe: 'btn-primary' },
};

// Met à jour le badge et le bouton du chantier selon son statut.
function rendreChantier(button, statut) {
    const action = ACTIONS[statut];
    const badge = document.querySelector(`#statut-${button.dataset.chantierId}`);

    badge.textContent = statut;
    badge.className = `badge ${BADGE_CLASSES[statut]} fs-6 px-3 py-2`;

    button.dataset.statut = statut;
    button.className = `btn ${action.classe} js-statut`;
    button.textContent = action.libelle;
    button.disabled = false;
}

document.querySelectorAll('.js-statut').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;

        const response = await fetch(`/chantier/${button.dataset.chantierId}/statut`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': button.dataset.csrfToken,
            },
            body: JSON.stringify({ statut: ACTIONS[button.dataset.statut].cible }),
        });

        const data = await response.json();

        rendreChantier(button, data.statut);
    });
});
