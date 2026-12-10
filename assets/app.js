/*
 * Point d'entrée JS (AssetMapper / importmap).
 * Bootstrap (CSS + JS) est chargé depuis le CDN dans base.html.twig.
 */
import './styles/app.css';
import { initRechercheLive } from './recherche-live.js';

const formRecherche = document.querySelector('[data-recherche-live]');
if (formRecherche) initRechercheLive(formRecherche);

// Confirmation des actions destructrices : <form data-confirm="Supprimer cette offre ?">
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Formulaire d'entretien : n'afficher que le champ utile (lieu ou lien visio).
const syncEntretien = () => {
    const choix = document.querySelector('input[name="entretien[type]"]:checked');
    if (!choix) return;
    document.querySelectorAll('[data-entretien-champ]').forEach((bloc) => {
        bloc.hidden = bloc.dataset.entretienChamp !== choix.value;
    });
};
document.addEventListener('change', (e) => {
    if (e.target.name === 'entretien[type]') syncEntretien();
});
document.addEventListener('DOMContentLoaded', syncEntretien);
