# Design system JobFind

Fichier source : `assets/styles/app.css` (variables CSS + composants, au-dessus de Bootstrap 5.3).
Maquettes statiques : `docs/maquettes/*.html` (ouvrir directement dans un navigateur).

## Intention

JobFind s'adresse à de jeunes ingénieurs et techniciens tunisiens et aux recruteurs qui les embauchent.
L'interface doit être **sobre, lisible et rassurante** : chercher un emploi est stressant, l'outil ne doit
rien y ajouter. Une seule audace visuelle : le **suivi de candidature en 4 étapes**, parce que c'est la
réponse à la question que se pose chaque candidat (« où en est ma candidature ? »).

## Couleurs

| Jeton | Valeur | Usage | Contraste sur blanc |
| --- | --- | --- | --- |
| `--jf-bleu` | `#1C5FA8` | Actions, liens, étapes franchies (bleu des portes de Sidi Bou Saïd) | 6,4:1 |
| `--jf-encre` | `#12233D` | Texte, en-tête de l'accueil | 15,6:1 |
| `--jf-encre-douce` | `#4A5A70` | Texte secondaire | 7:1 |
| `--jf-fond` | `#F5F7FA` | Fond de page | — |
| `--jf-ligne` | `#D9E0EA` | Bordures | — |
| `--jf-ocre` | `#E8A93A` | Anneau de focus, accents ; jamais comme couleur de texte | — |

États (badges, messages) : succès `#1E7A4C`, alerte `#8A5A00`, danger `#B42318`, neutre `#4A5A70`,
chacun sur son fond pâle avec un contraste ≥ 4,5:1.

## Typographie

- **Archivo** (variable, largeur 112–125, graisse 700–900) pour les titres : une grotesque large, affirmée,
  qui donne l'identité sans décor.
- **Atkinson Hyperlegible** pour le texte : dessinée pour les personnes malvoyantes, elle distingue
  nettement I/l/1 et O/0, utile pour lire des références, des dates et des salaires.
- Échelle : corps 17 px, h3 19 px, h2 22–28 px, h1 30–42 px, titre d'accueil jusqu'à 70 px.
  Longueur de ligne limitée à 68–70 caractères (`.texte-mesure`, `.jf-description`).

## Composants

| Composant | Classe | Notes |
| --- | --- | --- |
| Carte d'offre | `.jf-offre` | Toute la carte est cliquable (lien étendu), mais un seul lien dans l'ordre de tabulation |
| Suivi de candidature | `.jf-suivi` (+ `--mini`, `--acceptee`, `--refusee`) | Liste ordonnée, `aria-current="step"` sur l'étape en cours |
| Badge de statut | `.jf-badge--{neutral,info,primary,success,warning,danger,muted}` | Couleur + icône + texte : jamais la couleur seule |
| Indicateurs | `.jf-kpis` / `.jf-kpi` | Chaque chiffre mène à la liste filtrée correspondante |
| Filtres | `.jf-filtres` | Liens (pas de JS), `aria-current="page"` sur le filtre actif |
| Sous-navigation | `.jf-sous-nav` | Verticale sur ordinateur, défilement horizontal sur mobile |
| État vide | macro `ui.vide()` | Dit quoi faire ensuite, avec un bouton d'action |
| Barres / histogramme | `.jf-barres`, `.jf-histo` | Statistiques admin sans librairie JS |
| Messagerie | `.jf-fil`, `.jf-msg`, `.jf-msg--moi` | `role="log"` |

Les macros Twig sont dans `templates/_partials/_macros.html.twig` : `logo`, `badge`, `contrat`, `suivi`,
`vide`, `csrf_bouton`.

## Accessibilité (objectif WCAG 2.1 AA)

- Lien d'évitement « Aller au contenu principal » ; `lang="fr"` ; un seul `h1` par page.
- Focus clavier visible partout (anneau ocre de 3 px), y compris sur les puces de compétences et les cartes de profil.
- Toutes les icônes décoratives en `aria-hidden="true"` ; les boutons-icônes ont un libellé masqué.
- Les liens qui ouvrent un nouvel onglet l'annoncent.
- Messages flash en `role="status"` (ou `alert` pour les erreurs) ; compteur de résultats annoncé.
- Formulaires : libellés visibles, `autocomplete`, aides sous les champs, erreurs liées aux champs (Bootstrap).
- `prefers-reduced-motion` respecté ; aucune animation automatique.
- Responsive de 320 px à l'écran large : grilles qui passent en une colonne, tableaux défilables.

## Écrire dans l'interface

- Verbes d'action précis : « Envoyer ma candidature », « Publier l'offre », « Planifier et prévenir le candidat ».
- Le même mot du bouton au message : « Publier l'offre » → « Offre publiée ».
- Les erreurs disent quoi corriger (« Le CV doit être un fichier PDF »), sans s'excuser.
- Les pages vides proposent l'étape suivante.
