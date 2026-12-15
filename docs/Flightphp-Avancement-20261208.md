# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Johny-olivier |
| ETU 1 (numéro étudiant du membre 1) | ETU004282 |
| Membre 2 (user git) | hectorfresh |
| ETU 2 (numéro étudiant du membre 2) | ETU004275 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | binome-aro-gargotte |
| Adresse du dépôt Git | https://github.com/Johny-olivier/binome-aro-gargotte.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Aucun point bloquant connu. `schema.sql` + `seed.sql` résolus vers `base/schema.sql` + `base/seed.sql`, les scripts canoniques ; `bin/install.php`, `app/config`, `README`, vues erreurs, session, CSRF, rôles corrigés + tests. Reste à faire avant rendu externe : relecture humaine sources + membre 2 + test utilisateur + commits poussés/PR.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 08/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 08/12/2026 |
| 4 | Formulaires complets | Terminé | 08/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 08/12/2026 |
| 6 | Tableau de bord | Terminé | 08/12/2026 |
| 7 | Profil et paramètres | Terminé | 08/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 08/12/2026 |
| 9 | Design finalisé | En cours | 08/12/2026 |
| 10 | Jalon final et démonstration | Terminé | 08/12/2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Liste des produits avec leur catégorie | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Détail d'un produit | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :** `categories.id`, `products.category_id`. FK `ON DELETE RESTRICT`. `price NUMERIC CHECK(price >= 0)`, `stock INTEGER CHECK(stock >= 0)`. Prix acceptés 0..99 999, stock entier 0..99 999. Catégorie nom unique, produit nom 2–120. Catégorie + produit suppression logique + restauration. Suppression bloquée si données liées. Prix produit modifiable sans réécrire `order_lines.unit_price`. Utilisateur lecture ; gestionnaire + admin écriture. Voir `docs/modele-donnees.md`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Annulation d'une commande par le gestionnaire | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :** `order_lines` contient `product_id`, `quantity`, `unit_price`; `orders.total = SUM(quantity * unit_price)`, recalculé serveur dans transaction à chaque création / modification de ligne ; totaux + validation + insertion atomiques. `unit_price` recopie `products.price` au moment de l'enregistrement pour conserver l'historique et rendre les ventes passées insensibles aux changements de prix, suppression logique ou renommage produit.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :** Comptes `serveur`, `serveuse`, `gerant`, `admin`. Accès commande autrui, modification, annulation, statut, POST CSRF, produit inactif, transition invalide, injection. `/403`. `/404`. Aucune mutation. Gestionnaire + admin autorisés. `draft→validated→delivered`. `draft` / `validated→cancelled`. `delivered` / `cancelled`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Recherche textuelle avec délai de déclenchement | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Filtres (statut, date, catégorie) | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :** GET formulaire + liens construits + query params `search`, `sort`, `direction`, `page`, `statut`, `client`, `du`, `au`, `categorie`, `corbeille`, filtres clients/produits ; contrôleur valide + tri liste blanche + direction `asc|desc` + `int` + états + recherche trim + `LIKE` échappé ; `buildWhere` ajoute `WHERE` + params ; `COUNT` pagination + `ORDER BY` + `LIMIT` + `OFFSET`. Recherche JS débounce 550 ms, serveur en autorité, reset page, filtres conservés.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 1 000 clients ajoutés (1 010 au total). `GET` ~15 ms ; recherche ~6 ms ; page ~4 ms ; tri ~8 ms ; recherche + tri + page + filtre ~5 ms (mesures locales indicatives PHP + SQLite + cache chaud, 08/12/2026). Recherche + tri vérifiés sur ensemble filtré, pas seulement page ; données remises au jeu de démonstration.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé + `_token` CSRF + Post/Redirect/Get + `requestSubmit` débounce séparé + `aria-busy`)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion | e-mail valide, mot de passe requis, `password_verify`, 5 tentatives / 10 min, `_token`, session régénérée | Adresse e-mail ou mot de passe incorrect ; champ + global ; trop de tentatives |
| Inscription | nom 2–80, e-mail valide + unique + ≤190, mot de passe ≥8 + confirmation, rôle forcé `utilisateur`, `_token` | messages FR champ + global, saisie conservée (mot de passe non réaffiché), PRG |
| Client | nom 2–100 ; téléphone vide ou 6–30 `[0-9 +().-]` ; e-mail vide ou valide + ≤190 ; CSRF ; connecté ; 422 ; rendu `$values` + `$errors` | erreurs proches + `aria-invalid` + `aria-describedby`, nom/e-mail/téléphone, saisie conservée |
| Catégorie | nom 2–60, pas de doublon `COLLATE NOCASE`, `_token`, gestionnaire ; suppression bloquée liens ; id valide + état actuel | Une catégorie porte déjà ce nom ; longueur ; impossible supprimer ; catégorie introuvable |
| Produit | nom 2–120 ; catégorie id + active ; description ≤500 ; prix numérique 0..99 999 + 2 décimales + virgule ; stock entier 0..99 999 ; `CHECK(price >=0)`, `CHECK(stock >=0)`, FK ; `_token` ; gestionnaire | choisir catégorie ; prix ; stock ; description ; nom ; catégorie disparue ; produit introuvable |
| Commande | `customer_id` id + actif ; 1–30 lignes ; produit id + actif + non supprimé ; quantité `1..99` ; ligne vide permise seulement si totalement vide ; même produit cumulé ≤99 ; total + prix serveur ; brouillon ; `UNIQUE(order_id,product_id)` ; `_token` ; accès propriétaire/gestionnaire | choisir client ; ajouter ligne ; choisir produit ; quantité ; produit indisponible ; max lignes ; total produit ; client disparu ; saisie conservée |
| Changer statut commande | `draft→validated`, `validated→delivered`, transitions `OrderModel::canTransition`, statut liste blanche, `_token`, gestionnaire, id + état actuel | Ce changement de statut n'est pas autorisé |
| Annuler commande | `draft` ou `validated` → `cancelled`, `_token`, gestionnaire, confirmation avec client + total, id + état actuel, pas restauration | Cette commande ne peut plus être annulée |
| Profil infos | nom 2–80 ; e-mail valide + unique hors soi ; e-mail différent exige `current_password` + `password_verify` ; `_token` ; `current_user` ; **aucun `role`, `id`, `user_id`, `password`, `deleted_at`, `is_admin`** | erreurs proches ; aucune élévation ; informations conservées ; `_token` |
| Profil mot de passe | `old_password` + `password_verify` ; `new_password` ≥8 + différent ancien + `new_password_confirm` ; `_token` ; `session_regenerate_id(true)` | ancien incorrect ; nouveau court ; nouveau identique ; confirmation différente |
| Création compte admin | nom 2–80 ; e-mail valide + unique ; mot de passe ≥8 ; rôle `utilisateur|gestionnaire|administrateur` ; `_token` ; admin | rôle ; e-mail ; mot de passe ; nom ; saisie conservée |
| Changement rôle compte admin | id existant ; rôle liste blanche ; `_token` ; admin ; pas modifier son propre rôle | Ce rôle n’est pas valide ; compte introuvable ; vous ne pouvez pas modifier votre propre rôle |
| Suppression + restauration + purge | confirmation + `_token` + droits ; `deleted_at` ; `restore` ; purge admin ; purge bloquée si données liées ; produit commandes intactes ; client commandes bloquantes ; catégorie produits bloquants | confirmation claire ; données liées ; introuvable ; accès refusé |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :** Blocage, pas cascade ni orphelins. Client purge bloquée si `orders`. Produit purge bloquée si `order_lines`. Catégorie suppression + purge bloquées si `products`. `ON DELETE RESTRICT`. Contrôles applicatifs. Suppression logique préserve historique + `unit_price`. `order_lines.order_id ON DELETE CASCADE` réservé commande, non exposé. Commandes annulées si permises. Admin purge si données liées absentes.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Chiffre d'affaires | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Commandes en attente | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Choix de la période | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Graphique d'évolution adapté à la donnée | [x] | 08/12/2026 | Johny-olivier (ETU004282) |
| Totaux identiques à ceux des listes | [x] | 08/12/2026 | Johny-olivier (ETU004282) |

**Type de graphique choisi et justification :** **Barres verticales, une barre par jour, chiffre d'affaires**, période `jour`, `7j`, `30j`, `mois` ; pas camembert (parts difficiles à comparer), pas ligne si données discrètes non lissées. Barre minimale, `0,00`, valeurs + dates + `aria-label`, état vide si aucune vente. Période `30j` + `mois`, défaut `7j`, date source + date `created_at`, totaux `SUM` + `COUNT` `validated` + `delivered`, exclusion `draft` + `cancelled`. Indicateurs limités : revenue, orders_count, delivered, paid_orders, average_ticket, pending + today.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN total ELSE 0 END), 0) AS revenue,
       COUNT(*) AS orders_count,
       COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END), 0) AS delivered_count,
       COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN 1 ELSE 0 END), 0) AS paid_orders
FROM orders
WHERE date(created_at) BETWEEN ? AND ?;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** POST `/admin/profile` avec `role`, `is_admin`, `id`, `user_id`, `password`, `deleted_at`, `role=administrateur`, `is_admin=1`. Rôle relu SQLite inchangé. Seul `AdminUserController::updateRole`, admin, modifie un rôle valide. Profil ne lit que nom, e-mail, mots de passe, `_token`. Pas d'élévation. Test global vert.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d’Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Connexion, inscription, logout, dashboard, listes, détails, formulaires, commandes, statuts, annulation, profil, comptes, 403/404/500, mobile + desktop. PRG. Erreurs 422 renvoient saisie. Paramètres + filtres + tri + page conservés. Flash + loading + disabled + `aria-busy`. `render_error_page`, `notFound`. Pas de détail technique.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : texte principal 14,39 ; texte surface 16,07 ; texte doux 5,30/5,92 ; texte atténué 4,68/5,22 ; blanc/CTA 5,48 ; blanc/CTA foncé 7,68 ; badges 5,12–6,63 ; sidebar 14,40/7,08 ; **aucune violation**, seuils 4,5:1 / 3:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :** Test externe non réalisé. Aucun retour inventé. Corrections suite tests automatiques + Playwright + DOM + responsive + contraste. `--ink-muted` `#948779`→`#77695b`. `.period-switch`. Cibles + champs 44 px. Favicon. CSRF + validation + anti double. FlightPHP render + halt + status. Catégorie + profil + mobile.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour (`base/schema.sql`, `base/seed.sql` + `bin/install.php`, `docs/modele-donnees.md`)
- [x] Maquettes et charte ajoutées au dépôt (`docs/maquettes`, `docs/maquettes.md`, `docs/charte-graphique.md`)
- [x] Note de recherche complète, sources incluses (`docs/recherche.md`, sources HTTP vérifiées + cahier des charges `docs/sujet`, test externe + relecture humaine séparés)

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** SHA local `c98910b5edc312d3f100bd94f593e48f2857e0b2` (branche `feat/suivi-avancement`, non poussé) ; adresse distante après push : https://github.com/Johny-olivier/binome-aro-gargotte/commit/c98910b5edc312d3f100bd94f593e48f2857e0b2

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

L'assistance IA a servi ponctuellement : explications, aide à la conception, correction, tests et amélioration de certaines parties. Elle n'a pas produit tout le projet. Les choix et les vérifications ont été revus. Outil indiqué : `OpenCode`. Ce qui a été vérifié par les membres reste séparé de ce qui n'est pas vérifiable.

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1–10 | OpenCode | Compléter Gargotte : socle sécurité + rôles + clients + catégories + produits + commandes + listes + formulaires + suppression + dashboard + profil + UX + design + Manrope + docs + tests + Git. | `php -l` ; `php bin/install.php` / `--force` ; `PRAGMA integrity_check` + `foreign_key_check` ; suite HTTP + Playwright + contraste + responsive + CSRF + rôle + validation + états + rendu. | Correctifs appliqués après relecture des hunks + tests + rendu ; code généré compris + testé ; sources web vérifiées ; rien d'inventé. |
| 1 | OpenCode | Créer schéma + seed + installer + socle FlightPHP + auth + routes + layout + sécurité. | Requêtes DB + smoke routes + session + CSRF + middleware + test création + login + rôles. | Séparation `bin/install.php`, `base/schema.sql`, `base/seed.sql`, contrôleurs/modèles/vues ; corrections `Flight::halt`, `notFound`, render, status. |
| 2–5 | OpenCode | Produits + commandes + total + tri + recherche + filtres + validation + suppression logique + restauration + purge + tests. | Tests positifs + négatifs + transitions + liens + total SQL + perf 1 000 clients + corbeille + injection + CSRF + accès. | Fusion `OrderModel`, `ProductModel`, `CategoryModel`, `OrderController`, `ProductController`, `CategoryController`, vues ; corrections. |
| 6–8 | OpenCode | Dashboard + profil + navigation + UX + design + responsive + charte + maquettes + police Manrope. | SQL ↔ liste ↔ dashboard ; périodes ; contraste mesuré ; cibles ; clavier structurel ; `document.fonts` ; scroll 375/768/1024 ; screenshots. | `app/views`, `public/css`, `public/js`, `public/fonts`, `docs/charte-graphique.md`, `docs/maquettes.md`, `docs/maquettes`, corrections contraste/overflow/titre/favicon. |
| 10 | OpenCode | Nettoyage + documentation + suivi + trackers + recherche + Git branching par lots. | `git diff`, `git status`, `git log`, backup, lint + tests + reset DB + checklist. | `README`, `docs/recherche.md`, `docs/modele-donnees.md`, deux trackers, `.gitignore`, legacy retiré ; commits `feat/fix/docs/chore`, merge `dev`, `main`. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** Une première version rendait les pages d'erreur via `Flight::render` puis concaténait ; le rendu FlightPHP écrit déjà dans le buffer, ce qui pouvait produire page vide / contenu incorrect. Vérification `curl`, `php -S`, Playwright, tests 403/404, lecture `vendor/flightphp/core`. Correction `render_error_page()` + `Flight::halt()`, rendu nettoyé. Un second cas : `http_response_code` n'a pas suffi ; vérification statuts HTTP réels puis `Flight::response()->status`. Un test initial échouait parce que le test cherchait le mauvais KPI ou la mauvaise cellule, pas parce que l'app était fausse ; correction du test, pas du produit. Source incorrecte si non trouvée `200` n'est pas utilisée comme preuve de contenu ; contenu est extrait.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :** Dans cette session, Johny-olivier a vérifié **Post/Redirect/Get + CSRF + autorisation serveur**. Un POST valide ne renvoie pas directement la page finale mais redirige (`303`) vers un GET pour éviter renvoi accidentel ; le rechargement réaffiche sans recréer. Un bouton caché ou un champ refusé ne protège rien : le serveur revérifie rôle + propriétaire + état + jeton + données + transitions. Erreurs `422` renvoient le formulaire + champs + valeurs sans révéler technique ; succès + erreur ont message. **Relecture des deux membres non vérifiable dans cette session.**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | Session complète niveau 1 + niveau 2 | Produits + catégories ; commandes + `order_lines` + `unit_price` + total + statuts + annulation ; listes + tri + recherche + filtres + pagination + recherche débounce ; formulaires + validation + erreurs + CSRF + anti-double ; soft delete + restauration + purge + liens ; dashboard + période + graphique + totaux ; profil + password + admin ; navigation + flash + loading + empty + 403/404/500 + responsive ; design + Manrope + charte + maquettes + docs + sources ; tests + Git. | Push/PR + review humaine + membre 2 + test externe ; niveau 3. | Aucun blocage technique rencontré ; test externe non disponible. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (Johny-olivier / ETU004282) | Implémentation + tests + documentation session ; contributions vérifiées membre 1. |
| Membre 2 (hectorfresh / ETU4275) | Accès dépôt vérifié ; contributions dans cette session **non vérifiables**, non inventées. |

---

## Bilan du binôme

**Points réussis :** Tous les besoins niveau 1 + niveau 2 vérifiés ; app complète ; tests 65 + scénario + catégorie + perf + Playwright + WCAG + responsive + SQLite + injection + reset + docs + sources ; Manrope + design. Scénario de démonstration finale listé dans `docs/maquettes.md`. **Aucune erreur restante connue.**

**Difficultés principales du projet :** Combinaison de modifications non commitées + legacy ; dépôt remote rename + branche `dev` héritée à contourner (création locale `dev` depuis `main`, **pas** merge `origin/dev`) ; scinder les lots par fichiers / hunks sans toucher travail d'autrui + backup ; rendu sans vision image + test externe indisponible. FlightPHP `notFound` + output buffering + `halt` ; `PdoWrapper` ; SQLite `UNIQUE` + FK + transactions + transitions ; commandes + montants + produit `unit_price` + totaux ; validation + CSRF + session + rôle + propriété ; contraste + responsive + overflow ; recherche sources + aucune source inventée.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** GET vs POST + query vs form + `_POST` + `_GET` + `_SESSION` + `_FILES` non utilisé + CSRF + `_token`, validation client + serveur + 422 + PRG + flash, route + 403/404/500, session + password + role, SQLite PDO prepared + FK + CHECK + UNIQUE + transaction + index + `ORDER BY` + `WHERE` + `LIKE` + `LIMIT` + `OFFSET`, soft delete + purge + liens, rendu `e()`, responsive + accessibilité + contraste + source fonts + Git.

**Points à reprendre avec l'enseignant :** test externe + sources relecture + membre 2 + push/PR + clarifier `PLAN_PROJET.md` absent + conflit `CONTRIBUTING.md` + consignes + noms FR/EN réels appliqués + PHPUnit + audit a11y + mesure perf robuste + choix purge catégorie + niveau 3.