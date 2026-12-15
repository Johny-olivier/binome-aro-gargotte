# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Johny-olivier |
| ETU 1 (numéro étudiant du membre 1) | ETU004282 |
| Membre 2 (nom, prénom) | hectorfresh |
| ETU 2 (numéro étudiant du membre 2) | ETU004275 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | binome-aro-gargotte |
| Adresse du dépôt Git | https://github.com/Johny-olivier/binome-aro-gargotte.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 08/12/2026 |
| 2 | Environnement installé | En cours | 08/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 08/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | 08/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 08/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/2026 |
| 7 | Authentification et rôles | Terminé | 08/12/2026 |
| 8 | Maquettes et retours visuels | Terminé | 08/12/2026 |
| 9 | Jalon de fin de séance | Terminé | 08/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** B1 (ETU004282) : dépôt, `.gitignore`, règles, structure et premier commit. B2 (ETU4275) : clone et branche d'essai, dès que le remote est disponible.

**Difficultés rencontrées :** Aucune blocante ; vérification `gh repo view` + `gh api .../collaborators`. Le dépôt est renommé `binome-aro-gargotte`, l'ancienne adresse GitHub redirige. Travail session organisé en branches `feat/<étape>-<sujet>` depuis `dev`, commits FR, merge `dev` puis `main` ; aucun push effectué dans cette session.

---

## Étape 2 : Environnement

- [x] PHP installé (version : PHP 8.3.6)
- [x] Composer installé (version : Composer 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`, `sqlite3` aussi présente)
- [ ] Environnement identique ou comparable chez les deux membres : non vérifiable dans cette session ; local vérifié PHP 8.3.6 + `pdo_sqlite`.

**Difficultés rencontrées et solutions trouvées :** Projet initialement billetterie / GargoteApp ; contenu Gargotte retrouvé sur `main` ; `origin/dev` abandonnée. Travail repris depuis `main`, pas de cherry-pick billetterie. Strict types + FlightPHP render + réponses explicites corrigés ; login hors page 404 `Flight::halt` ; statuts FlightPHP `response()->status`. FlightPHP `notFound` + router + sortie buffering inspectés dans `vendor/flightphp/core`.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : squelette `flightphp/skeleton` (minimal non retenu)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie méthode + URL + éventuels champs ; FlightPHP compare à `$router`, applique `AuthMiddleware` + `SecurityHeadersMiddleware`, appelle le contrôleur ; le contrôleur valide + consulte `Model` + rend `views` + flash ou redirige ; réponse HTML / 303 / 403 / 404 / 422 revient au navigateur. Les actions POST sont CSRF + serveur ; les écritures validées finissent Post/Redirect/Get.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres — membre 1 OK ; relecture membre 2 non vérifiable dans cette session
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous + `docs/recherche.md`)
- [x] Réponses aux pistes de recherche commencées + `docs/recherche.md` sourcé

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page de connexion | Oui | Oui | Oui | Oui |
| Se connecter / s'inscrire | Oui | Oui | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Créer / modifier un client | Non | Oui | Oui | Oui |
| Supprimer / restaurer un client ; purge définitive si aucune commande | Non | Non | Supprimer/restaurer | Oui |
| Voir les produits (carte) | Non | Oui | Oui | Oui |
| Créer / modifier un produit | Non | Non | Oui | Oui |
| Créer une commande ; modifier son brouillon | Non | Ses commandes | Toutes + accès gestionnaire | Oui |
| Changer statut (validation/livraison) ; annuler une commande | Non | Non | Oui | Oui |
| Supprimer définitivement une commande | Non | Non | Non | Non |
| Gérer les comptes ; modifier les rôles | Non | Non | Non | Oui |
| Modifier son rôle depuis son profil | Non | Non | Non | Non |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | Hachage `password_hash(PASSWORD_BCRYPT)` + `password_verify`, pas de clair, pas de renforcement artificiel, limitation des tentatives, mot de passe actuel avant changement sensible ; pas de secret Git. | OWASP Password Storage https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html ; PHP `password_hash` https://www.php.net/manual/en/function.password-hash.php |
| Session ou jeton : quelle différence ? | Session serveur + cookie opaque `httponly`, `samesite=Lax`, `secure` HTTPS, `strict_mode`, `use_only_cookies`, régénération, expiration inactivité + absolue. Jeton signé transporte des revendications ; expiration/révocation/secret requis ; session vs état. | OWASP Session Management https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html ; OWASP Authentication https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | Authentification = identité ; autorisation = permission. Vérifications `require_login`, `require_manager`, `require_admin`, `require_order_access`, `is_manager`, `is_admin`, rôles en liste blanche + propriété + état + CSRF **côté serveur**, pas seulement menu/bouton ; tentative par identifiant refusée. | OWASP Authorization https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html ; FlightPHP Security https://docs.flightphp.com/learn/security |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Route = méthode + schéma + gestionnaire ; groupes + `@id` + middleware. Adresse inconnue → 404 humaine ; id inexistant/supprimé → 404 ; refus → 403 ; erreur → 500 sans détail. Post/Redirect/Get, fil d’Ariane, retour + contexte. | FlightPHP Routing https://docs.flightphp.com/learn/routing ; NN/g Breadcrumbs https://www.nngroup.com/articles/breadcrumbs/ ; Post/Redirect/Get https://en.wikipedia.org/wiki/Post/Redirect/Get |

Détails + sources complémentaires + autres pistes (liste, détail, formulaire, suppression, tableau de bord, profil, retour, design, N+1, recherche/filtres/tri) : `docs/recherche.md`.

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (`docs/modele-donnees.md`, Mermaid ER)
- [x] Fichier `schema.sql` écrit (`base/schema.sql`)
- [x] Fichier `seed.sql` avec des données de démonstration (`base/seed.sql`)
- [x] Base SQLite créée à partir des scripts (`php bin/install.php`, `php bin/install.php --force`)
- [x] Connexion PDO fonctionnelle (`PdoWrapper`, SQLite, `PRAGMA foreign_keys`, `busy_timeout`, `integrity_check`, `foreign_key_check`)

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :** User, Customer, Category, Product, Order, OrderLine. Clés PK/FK ; `UNIQUE`, `CHECK`, `NOT NULL`, `COLLATE NOCASE`, FK `ON DELETE RESTRICT`, `order_lines.order_id ON DELETE CASCADE`, index. `deleted_at` customers/categories/products. `orders.status` `draft|validated|delivered|cancelled` ; `order_lines.unit_price` recopié ; total recalculé transaction. Voir `docs/modele-donnees.md`.

**Difficultés rencontrées :** Legacy squelette + schémas `base/produit.sql`, `database/schema.sql`, `database/database.db`, vues obsolètes retirés ; SQLite ignore + untrack `database.db` ; `base/schema.sql` + `base/seed.sql` canoniques. `PDO::query` vs `PdoWrapper`, erreurs explicites, rendu strict.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Pagination | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Détail | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Modification | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Suppression avec confirmation | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :** Contrôleurs FlightPHP séparés `CustomerController`, modèle PDO `CustomerModel`, vues `customers/*`, helpers partagés. Requêtes préparées + tri liste blanche + échappement `e()`, validation serveur + CSRF + rôles, erreurs `$errors`, `$values`, `field_*`, flash + Post/Redirect/Get, 404 + 403, rendu `.table-wrap` + `.pagination`, client + commandes + purge règles. Modification/suppression/restauration purge aussi vérifiées.

**Détail par fonction :** Liste tri/recherche/filtres + pagination + corbeille + état vide. Fiche + données liées + historique + stats + actions + 404. Formulaire + validation + erreurs + saisie + CSRF + anti double. Modification + suppression + restauration + purge conditionnelle.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Déconnexion | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Protection des pages selon le rôle | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :** Id inexistant, accès par identifiant, commande d'un autre, POST CSRF absent, transition interdite, injection `role`, action interdite. Refus `/403`, `/404`, `422`. Aucune élévation ni mutation. Comptes `serveur`, `serveuse`, `gerant`, `admin`.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt (`docs/maquettes/`, `docs/maquettes.md`)
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Charte `docs/charte-graphique.md`. Palette terracotta + crème + noir chaud + accents. Pas violet-bleu. Manrope embarquée. Boutons `.btn--primary`, `.btn--secondary`, `.btn--danger`. Composants `.panel`, `.field`, `.custom-select`, `.table-wrap`, `.kpi`, `.chart`, `.badge`, `.flash`, `.empty-state`, `.confirm-card`, `.mobile-nav`, `.auth-card`. Grille + espacement + responsive + contraste.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible (branches feature `feat/*`, merge `dev`, `main`, French `feat/fix/docs/...`, aucun push)
- [x] `README` expliquant comment installer et lancer le projet + comptes de démonstration
- [x] Base SQLite créée par script + `schema.sql` + `seed.sql`
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit :** SHA local `c98910b5edc312d3f100bd94f593e48f2857e0b2` (branche `feat/suivi-avancement`, non poussé) ; adresse distante après push : https://github.com/Johny-olivier/binome-aro-gargotte/commit/c98910b5edc312d3f100bd94f593e48f2857e0b2

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | Session complète | Inspection Gargotte `main`, refonte FlightPHP + sécurité + clients + produits + catégories + commandes + dashboard + profil + comptes + CSS/JS + Manrope + docs + tests + reset + branches Git. | Push/PR, test externe, vérification membre 2, relecture humaine sources, screenshot inspection (modèle sans vision), niveau 3. | Aucun blocage technique rencontré ; test externe non disponible. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (Johny-olivier / ETU004282) | Session complète codage, tests, docs, Git ; contributions member 1 vérifiées localement. |
| Membre 2 (hectorfresh / ETU4275) | Accès dépôt vérifié `gh api collaborators` ; contributions dans cette session **non vérifiables**, rien inventé. |

---

## Bilan du binôme

**Points réussis :** Application complète niveau 1 + niveau 2. Authentification, rôles, clients, produits, catégories, commandes, listes, formulaires, suppression, tableau de bord, profil. Lint PHP, base SQLite, scénario, Playwright, responsive, contraste, injection rôle, reset, docs, Git. Aucune erreur restante connue.

**Difficultés principales du projet :** Legacy contradictoire Billeterie/BilleterieApp vs Gargotte ; repo `dev` abandonnée ; FlightPHP v3 output buffering + `notFound` + `halt` + response status ; `PdoWrapper` ; rendu CSRF + validation ; SQLite order + totals + transitions ; responsive `.period-switch` overflow ; contraste `--ink-muted` ; font Manrope embarquée ; Git worktree combiné à scinder par lots + vérifier hunks + backup.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** routes GET/POST + patterns + middleware + query/form/CSRF + session + rôle + propriété + 403/404 + Post/Redirect/Get + validation + échappement + SQLite prepared + FK + transaction + tris/filtres/pagination + soft delete + données liées + totaux + dashboard + rendu accessible + responsive.

**Points à reprendre avec l'enseignant :** Confirmation test externe + relecture sources + vérification membre 2 + rename remote + push/PR `dev`→`main` si souhaité + niveau 3 (reset password, AuditLog, historique) + couverture automatisée PHPUnit + comparaison rendu visuel (modèle sans image) + discussion choix catégorie purge + clarifier conflit CONTRIBUTING vs consignes session + PLAN_PROJET absent.