# Architecture de JobFind

## Vue d'ensemble

Application Symfony 7.4 monolithique, rendue côté serveur (Twig), en architecture MVC enrichie d'une couche
**service** et d'un **domaine riche** : les règles métier vivent dans les entités, les services orchestrent.

```
Requête HTTP
   │
   ▼
Contrôleur (mince) ── vérifie l'accès (#[IsGranted], Voters) ── lit le formulaire
   │
   ▼
Service applicatif (CandidatureManager, OffreManager, Notifier, FileUploader)
   │      orchestre : persistance, fichiers, notifications, e-mails
   ▼
Entité (Offre::publier(), Candidat::postuler(), Candidature::changerStatut()…)
   │      garantit les invariants, lève une DomainException si une règle est violée
   ▼
Repository (requêtes DQL optimisées) ──► MySQL
```

## Arborescence

| Dossier | Contenu |
| --- | --- |
| `src/Entity` | 17 entités Doctrine. `User` abstraite, héritage **JOINED** : `Candidat`, `Recruteur`, `Administrateur` |
| `src/Enum` | `TypeContrat`, `StatutOffre`, `StatutCandidature` (enums PHP « backed », avec `label()` et `badge()`) |
| `src/Repository` | Requêtes : recherche paginée, statistiques, recommandations |
| `src/Service` | Cas d'utilisation transverses (candidature, offres, notifications, uploads) |
| `src/Security` | `UserChecker` (compte bloqué / non vérifié), `EmailVerifier`, Voters |
| `src/Form` | Un FormType par formulaire ; `OffreSearchType` en GET (URL partageable) |
| `src/Controller` | Public, `Candidat/`, `Recruteur/`, `Admin/` — un préfixe d'URL par espace |
| `src/Dto` | Objets de formulaire non persistés (`OffreSearch`, `RegistrationData`) |
| `src/Pagination` | Paginator léger au-dessus de celui de Doctrine |
| `src/Command` | `app:alertes:envoyer` (cron) |
| `src/Twig` | Fonction `nb_notifications()`, filtre `il_y_a` |
| `src/DataFixtures` | Jeu de démonstration réaliste |

## Décisions d'architecture

1. **Héritage JOINED pour les utilisateurs.** Une table `user` commune (authentification) et une table par
   profil. Le rôle principal découle du type (`getRolePrincipal()`), il ne peut donc pas être incohérent.
   `#[CurrentUser] Candidat $candidat` dans un contrôleur renvoie un 403 si l'utilisateur n'est pas candidat.

2. **Domaine riche.** `Candidat::postuler()` refuse une offre fermée ou déjà postulée ;
   `Candidature::changerStatut()` refuse de modifier une candidature clôturée ; `Offre::publier()` refuse une
   offre expirée ou archivée. Ces règles sont testées sans base de données (`tests/Unit`).

3. **Deux niveaux de sécurité.** `access_control` protège les espaces par préfixe d'URL ; les **Voters**
   (`OffreVoter`, `CandidatureVoter`) protègent chaque objet : un recruteur ne voit que les candidatures de son
   entreprise, même en devinant un identifiant.

4. **CV privés.** Les CV sont stockés dans `var/uploads/cv` (hors de `public/`) et servis par `CvController`
   après vérification du Voter. Les logos, publics, sont dans `public/uploads/logos`.

5. **Notifications centralisées.** `Notifier` crée la notification in-app et envoie l'e-mail. Les e-mails
   passent par Messenger (transport `async`) : la requête de l'utilisateur n'attend pas le serveur SMTP.

6. **Enums PHP mappés par Doctrine** (`enumType:`) : pas de chaînes magiques pour les statuts, libellés et
   couleurs de badge définis à un seul endroit.

7. **Recherche en GET** avec un DTO : l'URL de résultats est partageable et le bouton « Précédent » fonctionne.

## Matrice des droits

| Action | Visiteur | Candidat | Recruteur | Admin |
| --- | :-: | :-: | :-: | :-: |
| Voir une offre publiée | ✓ | ✓ | ✓ | ✓ |
| Voir un brouillon | | | son entreprise | ✓ |
| Postuler | | ✓ (une fois, offre ouverte) | | |
| Modifier / archiver une offre | | | son entreprise | ✓ |
| Supprimer une offre | | | son entreprise, sans candidature | ✓ |
| Voir une candidature et le CV | | la sienne | son entreprise | ✓ |
| Changer le statut, planifier un entretien | | | son entreprise, non clôturée | |
| Bloquer un compte, modérer, statistiques | | | | ✓ |

## Sécurité — liste de contrôle

- Mots de passe hachés (`auto` → bcrypt/argon2) et ré-hachage automatique (`PasswordUpgraderInterface`).
- CSRF sur la connexion et sur **chaque** action POST (`csrf_token()` + `isCsrfTokenValid()`).
- Limitation des tentatives de connexion (`login_throttling`, 5 / minute).
- Vérification d'e-mail obligatoire avant la connexion (`UserChecker`).
- Uploads : type MIME et taille validés, nom de fichier régénéré (`FileUploader`).
- Redirections : seules les URL relatives au site sont acceptées (`OffreController::cibleSure`).
- Échappement automatique Twig ; aucun `|raw` sur une donnée utilisateur.

## Performances

- Index sur `offre(statut, date_expiration)`, `offre(ville)`, `candidature(statut)`, `notification(destinataire, is_lue)`.
- Jointures `addSelect` sur les listes (pas de requêtes N+1 pour l'entreprise et la catégorie).
- Pagination côté base (`setFirstResult` / `setMaxResults`).
- Compteur de notifications calculé une seule fois par page (`AppExtension`).

## Pistes d'évolution

API Platform pour une application mobile, recherche plein texte (MySQL FULLTEXT ou Meilisearch),
Symfony UX Turbo pour la messagerie en temps réel, export PDF des statistiques.
