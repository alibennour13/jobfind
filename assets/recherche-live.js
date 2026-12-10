/**
 * Recherche instantanée de la page d'accueil.
 *
 * Amélioration progressive : sans JavaScript, le formulaire envoie vers /offres et les puces sont des liens.
 * Avec JavaScript, les résultats se mettent à jour pendant la saisie, sans recharger la page.
 *
 * Performance : saisie temporisée (250 ms), requêtes obsolètes annulées (AbortController),
 * réponses mémorisées côté client, fragment HTML léger mis en cache 60 s côté serveur.
 */
const DELAI_SAISIE = 250;
const MIN_CARACTERES = 2;
const DELAI_INDICATEUR = 150; // évite le clignotement quand la réponse est rapide

export function initRechercheLive(form) {
    const endpoint = form.dataset.rechercheLive;
    const champQ = form.querySelector('[name="q"]');
    const champVille = form.querySelector('[name="ville"]');
    const resultats = document.getElementById('resultats-live');
    const titre = document.getElementById('titre-dernieres');
    const resume = document.getElementById('resume-live');
    const lienToutes = document.getElementById('lien-toutes');
    const puces = [...document.querySelectorAll('.jf-puces-filtre [data-categorie]')];
    if (!endpoint || !champQ || !resultats) return;

    const contenuInitial = resultats.innerHTML;
    const lienInitial = lienToutes?.getAttribute('href');
    const cache = new Map();
    let categorie = '';
    let minuterie = null;
    let controleur = null;
    let indicateur = null;

    const criteres = () => {
        const p = new URLSearchParams();
        const q = champQ.value.trim();
        const ville = champVille?.value.trim() ?? '';
        if (q.length >= MIN_CARACTERES) p.set('q', q);
        if (ville.length >= MIN_CARACTERES) p.set('ville', ville);
        if (categorie) p.set('categorie', categorie);
        return p;
    };

    const nomCategorie = () => puces.find((a) => a.dataset.categorie === categorie)?.dataset.nom ?? '';

    function decrire(total, p) {
        const morceaux = [];
        if (p.get('q')) morceaux.push(`pour « ${p.get('q')} »`);
        if (p.get('ville')) morceaux.push(`à ${p.get('ville')}`);
        if (p.get('categorie')) morceaux.push(`en ${nomCategorie()}`);
        return `${total} offre${total > 1 ? 's' : ''} ${morceaux.join(' ')}`.trim();
    }

    function chargement(actif) {
        clearTimeout(indicateur);
        if (actif) {
            indicateur = setTimeout(() => resultats.setAttribute('aria-busy', 'true'), DELAI_INDICATEUR);
        } else {
            resultats.removeAttribute('aria-busy');
        }
    }

    function restaurer() {
        controleur?.abort();
        chargement(false);
        resultats.innerHTML = contenuInitial;
        titre.textContent = titre.dataset.titreDefaut;
        resume.textContent = '';
        if (lienToutes && lienInitial) lienToutes.setAttribute('href', lienInitial);
        history.replaceState(null, '', location.pathname);
    }

    async function rechercher() {
        const p = criteres();
        if ([...p.keys()].length === 0) return restaurer();

        const url = `${endpoint}?${p}`;
        const pageComplete = `${lienInitial}?${p}`;
        if (lienToutes) lienToutes.setAttribute('href', pageComplete);
        history.replaceState(null, '', `${location.pathname}?${p}`);

        controleur?.abort();
        controleur = new AbortController();
        chargement(true);

        try {
            let html = cache.get(url);
            if (html === undefined) {
                const reponse = await fetch(url, {
                    signal: controleur.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!reponse.ok) throw new Error(`HTTP ${reponse.status}`);
                html = await reponse.text();
                cache.set(url, html);
            }
            resultats.innerHTML = html;
            const total = Number(resultats.querySelector('[data-total]')?.dataset.total ?? 0);
            titre.textContent = 'Résultats';
            resume.textContent = decrire(total, p);
            chargement(false);
        } catch (erreur) {
            if (erreur.name === 'AbortError') return; // une saisie plus récente a pris le relais
            chargement(false);
            resume.textContent = 'Recherche instantanée indisponible : appuyez sur Entrée pour voir tous les résultats.';
        }
    }

    const differer = () => {
        clearTimeout(minuterie);
        minuterie = setTimeout(rechercher, DELAI_SAISIE);
    };

    champQ.addEventListener('input', differer);
    champVille?.addEventListener('input', differer);

    // Puces de catégorie : filtrage immédiat (Ctrl/Cmd + clic garde l'ouverture dans un nouvel onglet)
    puces.forEach((puce) => {
        puce.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
            e.preventDefault();
            categorie = puce.dataset.categorie;
            puces.forEach((a) => a.setAttribute('aria-current', String(a === puce)));
            clearTimeout(minuterie);
            rechercher();
        });
    });

    // Entrée : page de résultats complète, avec la catégorie choisie
    form.addEventListener('submit', () => {
        form.querySelector('input[name="categorie"]')?.remove();
        if (categorie) {
            const champ = Object.assign(document.createElement('input'), { type: 'hidden', name: 'categorie', value: categorie });
            form.appendChild(champ);
        }
    });

    // Retour sur la page avec des critères dans l'URL (ex. après « Précédent »)
    const initiaux = new URLSearchParams(location.search);
    if (initiaux.has('q') || initiaux.has('ville') || initiaux.has('categorie')) {
        champQ.value = initiaux.get('q') ?? '';
        if (champVille) champVille.value = initiaux.get('ville') ?? '';
        categorie = initiaux.get('categorie') ?? '';
        puces.forEach((a) => a.setAttribute('aria-current', String(a.dataset.categorie === categorie)));
        rechercher();
    }
}
