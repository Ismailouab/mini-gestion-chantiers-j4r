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

// Messages de repli quand le serveur n'en fournit pas.
const MESSAGES_HTTP = {
    400: 'Requête invalide. Rechargez la page puis réessayez.',
    403: 'Votre session a expiré. Rechargez la page puis réessayez.',
    404: 'Ce chantier n’existe plus. Rechargez la page.',
};

const MESSAGE_GENERIQUE = 'La mise à jour a échoué. Réessayez dans un instant.';
const DELAI_MAX = 10000;

const alerte = document.querySelector('#ajax-message');

function masquerMessage() {
    alerte.className = 'alert d-none';
    alerte.textContent = '';
}

function afficherMessage(message, type) {
    alerte.textContent = message;
    alerte.className = `alert alert-${type}`;

    // Un succès disparaît tout seul, une erreur reste le temps d'être lue.
    if (type === 'success') {
        window.setTimeout(masquerMessage, 5000);
    }
}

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

function afficherChargement(button) {
    button.disabled = true;
    button.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Enregistrement…';
}

// Une erreur serveur peut renvoyer du HTML : on ne montre jamais ce contenu à l'utilisateur.
async function lireJson(response) {
    try {
        return JSON.parse(await response.text());
    } catch {
        return null;
    }
}

function messageErreur(error) {
    if (error.name === 'AbortError') {
        return 'Le serveur n’a pas répondu à temps. Vérifiez votre connexion puis réessayez.';
    }

    // fetch() lève un TypeError quand la requête n'a pas pu partir (réseau coupé, serveur arrêté).
    if (error instanceof TypeError) {
        return 'Connexion au serveur impossible. Vérifiez votre réseau puis réessayez.';
    }

    return error.message || MESSAGE_GENERIQUE;
}

async function envoyerStatut(button) {
    // Sans délai maximum, une requête sans réponse bloquerait le bouton indéfiniment.
    const arret = new AbortController();
    const minuteur = window.setTimeout(() => arret.abort(), DELAI_MAX);

    try {
        const response = await fetch(`/chantier/${button.dataset.chantierId}/statut`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': button.dataset.csrfToken,
            },
            body: JSON.stringify({ statut: ACTIONS[button.dataset.statut].cible }),
            signal: arret.signal,
        });

        const data = await lireJson(response);

        if (!response.ok || !data?.success) {
            throw new Error(data?.message ?? MESSAGES_HTTP[response.status] ?? MESSAGE_GENERIQUE);
        }

        return data;
    } finally {
        window.clearTimeout(minuteur);
    }
}

document.querySelectorAll('.js-statut').forEach((button) => {
    button.addEventListener('click', async () => {
        const statutInitial = button.dataset.statut;

        masquerMessage();
        afficherChargement(button);

        try {
            const data = await envoyerStatut(button);

            rendreChantier(button, data.statut);
            afficherMessage(data.message, 'success');
        } catch (error) {
            // Le statut n'a pas changé côté serveur : on remet le bouton comme avant.
            rendreChantier(button, statutInitial);
            afficherMessage(messageErreur(error), 'danger');
        }
    });
});
