<div align="center">

# JobFind

**Plateforme de recrutement en ligne pour ingénieurs et techniciens en Tunisie**

Recherche instantanée · Candidature avec CV · Suivi en 4 étapes · Entretiens · Messagerie · Alertes · Back-office

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?logo=symfony&logoColor=white)
![Doctrine](https://img.shields.io/badge/Doctrine-ORM%203-FC6A31)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Licence](https://img.shields.io/badge/licence-MIT-green)

<!-- Capture à placer dans docs/screenshots/ -->
<img src="docs/screenshots/accueil.jpeg" alt="Page d'accueil de JobFind : photo d'équipe en arrière-plan, barre de recherche et offres récentes" width="820">

</div>

---

## Sommaire

1. [Présentation](#présentation)
2. [Fonctionnalités](#fonctionnalités)
3. [Stack technique](#stack-technique)
4. [Démarrage rapide](#démarrage-rapide)
5. [Installation détaillée](#installation-détaillée)
6. [Comptes de démonstration](#comptes-de-démonstration)
7. [Architecture](#architecture)
8. [Structure du projet](#structure-du-projet)
9. [Sécurité](#sécurité)
10. [Tests et qualité](#tests-et-qualité)
11. [Commandes utiles](#commandes-utiles)
12. [Dépannage](#dépannage)
13. [Conventions de contribution](#conventions-de-contribution)
14. [Déploiement](#déploiement)
15. [Feuille de route](#feuille-de-route)


---

## Présentation

Les candidats dispersent leurs recherches entre plusieurs sites et suivent mal l'état de leurs candidatures ;
les recruteurs reçoivent des CV par e-mail sans outil de tri. **JobFind** réunit les deux dans un espace unique,
sécurisé et traçable.

Projet réalisé dans le cadre du module de développement web à l'**ENISo** (École Nationale d'Ingénieurs de Sousse), 2026/2027.

| Profil | Ce qu'il peut faire |
| --- | --- |
| **Visiteur** | Rechercher et consulter les offres, créer un compte |
| **Candidat** | Gérer son profil et son CV, postuler, suivre ses candidatures, enregistrer des favoris, créer des alertes |
| **Recruteur** | Présenter son entreprise, publier des offres, trier les candidatures, planifier des entretiens, échanger avec les candidats |
| **Administrateur** | Gérer les comptes, modérer les offres et signalements, gérer les catégories, consulter les statistiques |

## Fonctionnalités

- **Recherche instantanée sur l'accueil** : les offres se mettent à jour pendant la saisie et au clic sur un domaine, sans recharger la page.
- **Recherche multicritère** : mots-clés, ville, catégorie, contrat, expérience, salaire, télétravail ; tri et pagination ; URL partageable.
- **Candidature en ligne** : CV PDF (2 Mo max.) et lettre de motivation ; une seule candidature par offre.
- **Suivi visuel en 4 étapes** : envoyée → étudiée → entretien → décision, mis à jour en temps réel par le recruteur.
- **Entretiens** : date, présentiel ou visioconférence, notification automatique du candidat.
- **Messagerie** recruteur ↔ candidat attachée à chaque candidature.
- **Notifications** in-app et par e-mail (envoi asynchrone).
- **Alertes emploi** quotidiennes ou hebdomadaires selon des critères enregistrés.
- **Recommandations** d'offres selon les compétences du profil.
- **Back-office** : statistiques, modération, gestion des comptes et des référentiels.
- **Tableaux de bord** candidat et recruteur avec bannière d'accueil, indicateurs cliquables et dernières activités.
- **13 entreprises de démonstration** (Sofrecom, Capgemini, TekConsult, Talan, Proxym, Actia, LEONI, Wevioo…) et 24 offres.
- **Boîte mail de test** aux couleurs de JobFind pour lire les e-mails envoyés en développement.
- **Interface accessible** (objectif WCAG 2.1 AA) et responsive, de 320 px à l'écran large.

<details>
<summary><strong>Performance front-end</strong></summary>

| Technique | Effet |
| --- | --- |
| Saisie temporisée (250 ms) + annulation des requêtes obsolètes (`AbortController`) | Une requête par mot, pas par lettre |
| Fragment HTML de 6 offres mis en cache 60 s (`/offres/apercu`) + cache côté navigateur | Réponse quasi instantanée pour une recherche déjà faite |
| Speculation Rules (`prefetch` au survol des liens d'offres) | Fiche d'offre ouverte sans attente sur Chrome et Edge ; les préchargements ne sont pas comptés comme des vues |
| Images WebP en 3 tailles (`srcset`), JPEG de secours | 33 à 89 Ko au lieu de 710 Ko |
| Image d'accueil préchargée en priorité (`fetchpriority="high"`) | Affichage plus rapide du premier écran |
| Dimensions d'images fixées, logos en `loading="lazy"` | Aucun décalage de mise en page |
| Amélioration progressive | La recherche et les filtres fonctionnent aussi sans JavaScript |

</details>

<details>
<summary><strong>Correspondance avec les cas d'utilisation (UC-01 à UC-20)</strong></summary>

| Cas d'utilisation | Implémentation |
| --- | --- |
| UC-01/02 Consulter, rechercher | `OffreController::index` et `::apercu`, `OffreRepository::search`, `assets/recherche-live.js` |
| UC-03 Créer un compte | `RegistrationController`, `Security/EmailVerifier` |
| UC-04 S'authentifier | `config/packages/security.yaml`, `Security/UserChecker` |
| UC-06 Profil et CV | `Candidat/EspaceCandidatController::profil`, `Service/FileUploader` |
| UC-07 Postuler | `OffreController::postuler`, `Service/CandidatureManager::postuler` |
| UC-08 Suivre ses candidatures | `EspaceCandidatController::candidatures`, macro Twig `ui.suivi` |
| UC-09 Favoris | `OffreController::favori` |
| UC-10 Alertes | `EspaceCandidatController::alertes`, `Command/EnvoyerAlertesCommand` |
| UC-11 Fiche entreprise | `Recruteur/EspaceRecruteurController::entreprise` |
| UC-12 Gérer ses offres | `Recruteur/OffreRecruteurController`, `Service/OffreManager` |
| UC-13/14/15 Statut, entretien | `Recruteur/CandidatureRecruteurController::show` |
| UC-16 Messagerie | `CandidatureManager::envoyerMessage` |
| UC-17 à 20 Administration | `Admin/AdminController` |

</details>

## Stack technique

| Couche | Choix | Pourquoi |
| --- | --- | --- |
| Framework | Symfony 7.4 LTS, PHP 8.2+ | Version supportée à long terme, attributs PHP natifs |
| Persistance | Doctrine ORM 3, MySQL 8 / MariaDB | Migrations versionnées, mapping des enums PHP |
| Vues | Twig, Bootstrap 5.3, AssetMapper, JavaScript natif (modules ES) | Pas de build Node, thème personnalisé par variables CSS |
| Sécurité | SecurityBundle, Voters, VerifyEmailBundle, RateLimiter | Contrôle d'accès par rôle **et** par objet |
| E-mails | Symfony Mailer + Messenger | Envoi asynchrone, la page ne bloque pas sur le SMTP |
| Outils | Docker Compose, Mailpit, phpMyAdmin, PHPUnit | Environnement reproductible en une commande |

## Démarrage rapide

> Prérequis : PHP 8.2+, Composer, [Symfony CLI](https://symfony.com/download) et Docker Desktop.

```bash
git clone https://github.com/oussemazayene/jobfind.git
cd jobfind
composer install
cp .env.local.dist .env.local
docker compose up -d
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
symfony serve -d
```

| Service | URL |
| --- | --- |
| Application | https://127.0.0.1:8000 |
| E-mails de test (Mailpit) | http://localhost:8025 |
| Boîte mail JobFind (lecture simplifiée) | ouvrir `tools/boite-mail/index.html` (Mailpit lancé avec `--api-cors "*"`) |
| phpMyAdmin | http://localhost:8080 |

## Installation détaillée

<details>
<summary><strong>Option A — Docker (recommandée)</strong></summary>

1. Installez Docker Desktop et lancez-le.
2. `docker compose up -d` démarre MySQL 8, phpMyAdmin et Mailpit.
3. Gardez la valeur par défaut de `DATABASE_URL` dans `.env.local` :
   ```dotenv
   DATABASE_URL="mysql://jobfind:jobfind@127.0.0.1:3306/jobfind?serverVersion=8.0.36&charset=utf8mb4"
   MAILER_DSN=smtp://127.0.0.1:1025
   ```
</details>

<details>
<summary><strong>Option B — XAMPP / Laragon (sans Docker)</strong></summary>

1. Vérifiez la version de PHP : `php -v` doit afficher **8.2 ou plus**.
2. Démarrez MySQL depuis le panneau XAMPP.
3. XAMPP fournit **MariaDB** : adaptez `.env.local` (version visible sur l'accueil de phpMyAdmin) :
   ```dotenv
   DATABASE_URL="mysql://root:@127.0.0.1:3306/jobfind?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
   ```
4. Pour recevoir les e-mails, installez [Mailpit](https://mailpit.axllent.org/) (exécutable seul) et gardez
   `MAILER_DSN=smtp://127.0.0.1:1025`. À défaut, validez un compte à la main :
   ```sql
   UPDATE user SET is_verified = 1 WHERE email = 'vous@exemple.tn';
   ```
</details>

<details>
<summary><strong>Partir d'un squelette Symfony neuf (si vous n'avez que le code source)</strong></summary>

```bash
symfony new jobfind --version="7.4.*" --webapp
cd jobfind
composer require symfonycasts/verify-email-bundle symfony/rate-limiter symfony/expression-language
composer require --dev orm-fixtures
# Copier src/, templates/, assets/, config/, tests/, docs/, var/uploads/, public/uploads/,
# compose.yaml, Makefile et .env.local.dist à la racine, en remplaçant les fichiers existants.
php bin/console make:migration
```
</details>

**Envoi des e-mails** : dans un second terminal, laissez tourner le consommateur Messenger :

```bash
php bin/console messenger:consume async -vv
```

## Comptes de démonstration

Chargés par `doctrine:fixtures:load`. Mot de passe commun : **`Password123`**

| Rôle | E-mail | Pour tester |
| --- | --- | --- |
| Administrateur | `admin@jobfind.tn` | Statistiques, modération, suspension de comptes |
| Recruteur (Sagemcom Tunisie) | `recruteur@jobfind.tn` | Publier une offre, changer un statut, planifier un entretien |
| Recruteur (Vermeg) | `rh@vermeg.tn` | Vérifier qu'un recruteur ne voit pas les candidatures d'une autre entreprise |
| Candidat | `candidat@jobfind.tn` | Postuler, suivre, favoris, alertes, messagerie |
| Recruteurs des autres entreprises | `sofrecom@demo.jobfind.tn`, `capgemini@demo.jobfind.tn`, `tekconsult@demo.jobfind.tn`, `talan@`, `proxym@`, `actia@`, `leoni@`, `wevioo@demo.jobfind.tn` | Une offre publiée par entreprise |

> **Astuce démo** : ouvrez une fenêtre privée pour être connecté en même temps comme candidat et comme recruteur,
> puis faites évoluer une candidature en direct devant le jury.

## Architecture

Application monolithique MVC avec une **couche service** et un **domaine riche** : les règles métier vivent dans les
entités, les services orchestrent persistance, fichiers et notifications.

```
Contrôleur (mince)  →  Service applicatif  →  Entité (règles métier)  →  Repository  →  MySQL
     │                       │
  Voters (droits)      Notifier → Messenger → Mailer
```

Décisions clés (détail dans [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)) :

- **Héritage JOINED** pour `User` → `Candidat`, `Recruteur`, `Administrateur` : le rôle découle du type.
- **Domaine riche** : `Candidat::postuler()` refuse une offre fermée ou déjà postulée, `Candidature::changerStatut()`
  refuse de modifier une candidature clôturée. Testé sans base de données.
- **Enums PHP** (`StatutOffre`, `StatutCandidature`, `TypeContrat`) mappés par Doctrine : aucun statut en chaîne libre.
- **CV hors du dossier public**, servis uniquement après vérification des droits.

Conception : cahier des charges LaTeX et diagrammes PlantUML dans [`docs/conception/`](docs/conception/).
Design system : [`docs/DESIGN_SYSTEM.md`](docs/DESIGN_SYSTEM.md).

## Structure du projet

```
├── assets/
│   ├── app.js                 Point d'entrée JavaScript
│   ├── recherche-live.js      Recherche instantanée de l'accueil
│   └── styles/app.css         Design system (variables CSS, composants)
├── config/packages/           security.yaml, twig.yaml…
├── docs/
│   ├── ARCHITECTURE.md        Choix techniques, matrice des droits
│   ├── DESIGN_SYSTEM.md       Couleurs, typographie, accessibilité
│   ├── conception/            Cahier des charges (LaTeX, PDF), diagrammes UML
│   └── maquettes/             Maquettes HTML statiques
├── src/
│   ├── Command/               app:alertes:envoyer
│   ├── Controller/            Public, Candidat/, Recruteur/, Admin/
│   ├── DataFixtures/          Données de démonstration
│   ├── Dto/                   Objets de formulaire non persistés
│   ├── Entity/                17 entités Doctrine
│   ├── Enum/                  Statuts et types de contrat
│   ├── Form/                  Formulaires Symfony
│   ├── Pagination/            Paginator léger
│   ├── Repository/            Requêtes DQL
│   ├── Security/              UserChecker, EmailVerifier, Voter/
│   ├── Service/               CandidatureManager, OffreManager, Notifier, FileUploader
│   └── Twig/                  Extensions Twig
├── public/images/             Photo d'accueil et de bannière (WebP 640/960/1344 + JPEG)
├── templates/                 Vues Twig, par espace
├── tests/Unit/                Tests du domaine et des Voters
├── tools/boite-mail/          Boîte mail de test aux couleurs de JobFind (lit l'API Mailpit)
├── compose.yaml               MySQL, phpMyAdmin, Mailpit
└── Makefile                   Raccourcis de développement
```

## Sécurité

| Mesure | Mise en œuvre |
| --- | --- |
| Mots de passe | Hachage `auto` (bcrypt / argon2) et ré-hachage automatique |
| Contrôle d'accès | `access_control` par espace + **Voters** par objet (`OffreVoter`, `CandidatureVoter`) |
| CSRF | Jeton sur la connexion et sur chaque action POST |
| Force brute | `login_throttling` : 5 tentatives par minute |
| Comptes | E-mail vérifié obligatoire, suspension par l'administrateur (`UserChecker`) |
| Fichiers | Type MIME et taille validés, nom régénéré, CV stockés hors de `public/` |
| Redirections | Seules les URL internes sont acceptées |
| Secrets | `.env.local` jamais versionné ; `APP_SECRET` unique par environnement |

> Avant toute mise en ligne : `composer audit` pour vérifier les vulnérabilités connues des dépendances.

## Tests et qualité

```bash
php bin/phpunit                       # tests unitaires (domaine, Voters)
php bin/console lint:twig templates   # syntaxe des templates
php bin/console lint:container        # cohérence de l'injection de dépendances
php bin/console doctrine:schema:validate   # mapping Doctrine ↔ base de données
composer audit                        # vulnérabilités des dépendances
```

Recommandé pour aller plus loin :

```bash
composer require --dev phpstan/phpstan friendsofphp/php-cs-fixer
vendor/bin/phpstan analyse src --level=6
vendor/bin/php-cs-fixer fix src --rules=@Symfony
```

## Commandes utiles

| Commande | Rôle |
| --- | --- |
| `make help` | Liste des raccourcis |
| `make reset` | Recrée la base avec les données de démo |
| `make worker` | Consomme la file d'e-mails |
| `php bin/console debug:router` | Liste les routes |
| `php bin/console app:alertes:envoyer --dry-run` | Simule l'envoi des alertes emploi |
| `php bin/console cache:clear` | Vide le cache |

## Dépannage

| Symptôme | Cause probable | Solution |
| --- | --- | --- |
| `An exception occurred in the driver: could not find driver` | Extension `pdo_mysql` désactivée | Décommenter `extension=pdo_mysql` dans `php.ini` |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL non démarré | `docker compose up -d` ou démarrer MySQL dans XAMPP |
| `Access denied for user` | Mauvais identifiants | Vérifier `DATABASE_URL` dans `.env.local` |
| Erreur de syntaxe SQL à la migration sous XAMPP | `serverVersion` incorrect | Mettre la version MariaDB exacte (`10.4.32-MariaDB`) |
| « Confirmez votre adresse e-mail » à la connexion | Compte non vérifié | Ouvrir le lien dans Mailpit ou `UPDATE user SET is_verified = 1` |
| Aucun e-mail reçu | Consommateur Messenger arrêté | `php bin/console messenger:consume async -vv` |
| « Mailpit est injoignable » dans `tools/boite-mail` | CORS non activé | Lancer `mailpit.exe --api-cors "*"` (ou `MP_API_CORS` dans Docker) |
| `Too many failed login attempts` | Limite de connexion atteinte | Attendre une minute |
| Page sans style | Cache des assets | `php bin/console cache:clear` puis recharger (Ctrl+F5) |
| La recherche de l'accueil ne se met pas à jour | `recherche-live.js` non chargé ou cache | `php bin/console debug:asset-map` doit lister `recherche-live.js`, puis Ctrl+F5 |
| Photo d'accueil absente | Dossier `public/images/tableau-de-bord/` manquant | Copier le dossier depuis le zip du projet |
| `The CSRF token is invalid` | Session expirée | Recharger la page et renvoyer le formulaire |

## Conventions de contribution

**Branches** : une branche par fonctionnalité, fusion par pull request.

```
main            version stable, démontrable
develop         intégration
feature/recherche-offres
fix/upload-cv
```

**Messages de commit** ([Conventional Commits](https://www.conventionalcommits.org/fr/)) :

```
feat(candidature): planifier un entretien depuis la fiche candidat
fix(offre): refuser la publication d'une offre expirée
docs(readme): ajouter la section dépannage
test(voter): couvrir le cas d'un recruteur d'une autre entreprise
```

**Avant chaque pull request** :

- [ ] `php bin/phpunit` passe
- [ ] `php bin/console lint:twig templates` passe
- [ ] Une migration accompagne tout changement d'entité (`make:migration`)
- [ ] Aucun secret ni fichier `.env.local` dans le commit
- [ ] Captures d'écran jointes pour tout changement d'interface

## Déploiement

Points de contrôle pour un serveur de production :

```bash
# .env.local sur le serveur
APP_ENV=prod
APP_SECRET=<chaîne aléatoire de 32 caractères>

composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate -n
php bin/console asset-map:compile
php bin/console cache:clear --env=prod
```

- Faire pointer le serveur web sur `public/`, jamais sur la racine du projet.
- Lancer le consommateur Messenger avec un superviseur (systemd ou Supervisor).
- Planifier les alertes emploi : `0 8 * * * php /var/www/jobfind/bin/console app:alertes:envoyer`.
- Sauvegarder la base **et** le dossier `var/uploads/` (CV).

## Feuille de route

- [x] Recherche, candidature, suivi, entretiens, messagerie, alertes, back-office
- [x] Recherche instantanée, filtres par domaine, préchargement des offres
- [x] Bannière des tableaux de bord, photo d'accueil optimisée, boîte mail de test
- [ ] Score de compatibilité candidat ↔ offre
- [ ] Réinitialisation du mot de passe (`make:reset-password`)
- [ ] Recherche plein texte (MySQL FULLTEXT ou Meilisearch)
- [ ] Messagerie en temps réel (Symfony UX Turbo / Mercure)
- [ ] API REST (API Platform) pour une application mobile
- [ ] Tests fonctionnels (`WebTestCase`) et intégration continue GitHub Actions

## Auteur

**Oussema Zayene** — élève ingénieur, ENISo
GitHub : [@oussemazayene](https://github.com/oussemazayene)

Projet académique réalisé sous la direction de *[nom de l'encadrant]*.

**Crédits** : la photo d'équipe de l'accueil et des tableaux de bord a été générée par IA (Google Gemini).
Polices Archivo et Atkinson Hyperlegible (SIL Open Font License), icônes Bootstrap Icons (MIT).

## Licence

Distribué sous licence MIT. Voir [`LICENSE`](LICENSE).
