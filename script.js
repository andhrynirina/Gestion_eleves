document.body.classList.add('entree');

function animerCompteurs() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    document.querySelectorAll('[data-compteur]').forEach(function (element) {
        const cible = Number(element.dataset.compteur);
        const suffixe = element.dataset.suffixe || '';
        const debut = performance.now();
        function image(maintenant) {
            const avancement = Math.min(1, (maintenant - debut) / 1000);
            const valeur = cible * (1 - Math.pow(1 - avancement, 3));
            element.textContent = new Intl.NumberFormat('fr-FR').format(Math.round(valeur)) + suffixe;
            if (avancement < 1) {
                requestAnimationFrame(image);
            }
        }
        requestAnimationFrame(image);
    });
}

animerCompteurs();

const barreOnglets = document.querySelector('.onglets');

if (barreOnglets) {
    document.querySelector('.contenu').classList.add('onglets-actifs');

    function choisirOnglet(nom) {
        document.querySelectorAll('[data-panneau]').forEach(function (panneau) {
            panneau.classList.toggle('actif', panneau.dataset.panneau === nom);
        });
        document.querySelectorAll('[data-onglet]').forEach(function (bouton) {
            bouton.classList.toggle('actif', bouton.dataset.onglet === nom);
        });
    }

    barreOnglets.addEventListener('click', function (evenement) {
        const bouton = evenement.target.closest('[data-onglet]');
        if (bouton) {
            choisirOnglet(bouton.dataset.onglet);
        }
    });

    choisirOnglet(location.hash.replace('#', '') || 'identite');
}

const fenetreEleve = document.getElementById('fenetre-eleve');

if (fenetreEleve) {
    const formulaireEleve = fenetreEleve.querySelector('form');

    function ouvrirFenetre(eleve) {
        formulaireEleve.reset();
        formulaireEleve.elements.action.value = eleve ? 'modifier' : 'ajouter';
        formulaireEleve.elements.id_eleve.value = '';
        document.getElementById('titre-fenetre').textContent = eleve ? 'Modifier l’élève' : 'Nouvel élève';
        if (eleve) {
            Object.keys(eleve).forEach(function (cle) {
                const champ = formulaireEleve.elements[cle];
                if (champ && eleve[cle] !== null) {
                    champ.value = eleve[cle];
                }
            });
        }
        fenetreEleve.showModal();
    }

    document.getElementById('bouton-ajouter').addEventListener('click', function () {
        ouvrirFenetre(null);
    });

    document.querySelectorAll('.bouton-modifier').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            ouvrirFenetre(JSON.parse(bouton.dataset.eleve));
        });
    });

    document.querySelectorAll('[data-fermer]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            fenetreEleve.close();
        });
    });
}

document.querySelectorAll('.formulaire-suppression').forEach(function (formulaire) {
    formulaire.addEventListener('submit', function (evenement) {
        if (!confirm('Supprimer définitivement cet élément ?')) {
            evenement.preventDefault();
        }
    });
});
