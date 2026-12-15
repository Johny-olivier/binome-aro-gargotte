# Suivi — TP Webservices REST avec versions

**Binôme** : Johny-olivier / hectorfresh
**Classe / promotion** : L3
**Dépôt Git** : projet Gargotte fourni (`binome-aro-billeterie`) — URL distante à compléter

> Les statuts décrivent l'implémentation. Les tests HTTP restent à exécuter sur une machine équipée de `pdo_sqlite`.

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | — | tag `v0`, branche `etape-1-webservice` |
| 1 | Isoler le modèle | Fait | — | `e6f239a` |
| 2 | Première route API v1 | Fait | — | `0c511d3` |
| 3 | Codes HTTP et erreurs JSON | Fait | — | `0c511d3` |
| 4 | POST, PUT, DELETE | Fait | — | `0c511d3` |
| 5 | Validation et format d'erreur v1 | Fait | — | `e6f239a`, `0c511d3` |
| 6 | Pourquoi versionner (exercice) | Fait | — | présent fichier |
| 7 | Version 2 | Fait | — | `3edcf1d` |
| 8 | Dépréciation de la v1 | Fait | — | `d34ebe6` |
| 9 | Documentation | Fait | — | voir commit final du TP |
| 10 | Facultatif | À faire | — | — |

**Adaptation au projet :** le sujet illustre la ressource `commandes`, mais Gargotte utilise la table `orders` et les classes `OrderModel`. Les routes livrées sont donc `/api/v1/orders` et `/api/v2/orders`. Le même modèle est appelé par les pages HTML et les deux versions de l'API.

**Limite de vérification :** le code PHP a passé `php -l` et les scripts Bash ont passé `bash -n`. Les appels HTTP n'ont pas pu être exécutés dans l'environnement de préparation, car l'extension PHP `pdo_sqlite` n'y est pas installée. Les scripts `tests/v1.sh` et `tests/v2.sh` sont fournis pour cette vérification sur l'environnement du binôme.

---

## 2. Preuves de fonctionnement

Les commandes ci-dessous sont les tests à exécuter après l'installation et le démarrage de l'application. Les réponses réelles ne sont pas recopiées ici, car elles n'ont pas pu être obtenues dans l'environnement de préparation.

### Partie 2 — `GET /api/v1/orders`

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders
```

Résultat attendu : `200`, `Content-Type: application/json` et un tableau JSON (éventuellement `[]`). **Non exécuté ici.**

### Partie 3 — 404 JSON

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders/99999999
curl -i -b cookies.txt http://localhost:8000/api/v1/inconnu
```

Résultat attendu : `404` avec un corps JSON contenant `erreur`. **Non exécuté ici.**

### Partie 4 — POST / PUT / DELETE

```bash
bash tests/v1.sh
```

Le script vérifie notamment les statuts `201`, `200` et `204` et enregistre les corps de réponse dans `/tmp/gargotte-api-tests`. **Non exécuté ici.**

### Partie 5 — Validation (400)

Le script envoie un `POST` avec un client invalide et des lignes vides.

```bash
bash tests/v1.sh
```

Résultat attendu pour ce cas : `400` et un objet JSON de la forme `{ "erreur": "..." }`. **Non exécuté ici.**

### Partie 7 — Liste v2 avec pagination et filtre

```bash
curl -i -b cookies.txt 'http://localhost:8000/api/v2/orders?page=1&limite=5&statut=draft'
```

Résultat attendu : `200`, un objet `data` et les métadonnées `meta.page`, `meta.limite`, `meta.total`. **Non exécuté ici.**

### Partie 8 — En-têtes de dépréciation sur la v1

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders
```

En-têtes attendus : `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`. **Non exécuté ici.**

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Un ancien client peut continuer à lire les champs qu'il connaît et ignorer le nouveau champ. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit `date_cmd` ne trouvera plus ce champ. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type du champ change et les clients qui attendent un nombre ne pourront plus l'utiliser directement. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Sans ce paramètre, le comportement précédent de la liste reste identique. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Le client attend un tableau à la racine et reçoit désormais un objet. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Le code HTTP et le sens de la réponse changent pour les clients qui traitent la liste vide comme un succès. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]`, c'est-à-dire un tableau JSON vide. Oui, c'est un JSON valide et le code HTTP reste `200`.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux contrôleurs appellent le même `OrderModel`. Les présentateurs v1 et v2 changent uniquement la forme des données renvoyées, pas l'accès à la base.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La règle se modifie dans `app/models/OrderModel.php`, dans `validateOrderInput()`. C'est le seul endroit où ajouter la règle métier : le formulaire web et les deux versions de l'API réutilisent cette méthode. Les présentations des erreurs restent adaptées à chaque version.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=` aurait pu être ajouté à la v1, car les clients qui n'envoient pas ce paramètre auraient conservé le comportement initial. Il est néanmoins réservé à la v2 pour suivre le cahier des changements imposé et garder un périmètre v1 stable.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |
| Un élément | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |
| Élément inexistant (404) | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |
| Création | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |
| Validation (400) | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |
| Suppression | Non vérifié | Comparaison HTTP impossible dans l'environnement de préparation (`pdo_sqlite` absent). |

Le script `tests/v1.sh` couvre ces appels et écrit les réponses dans `/tmp/gargotte-api-tests`. Il reste à lancer sur la base locale et à comparer les réponses enregistrées avant et après une évolution de la v2.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1 et 5 | Le projet n'utilise pas la table simplifiée `commandes` du sujet : les commandes sont `orders`, liées à des clients, utilisateurs et lignes de commande. | Adaptation du TP à `OrderModel`, sans créer un second modèle ni dupliquer les règles métier. |
| 4 | Les commandes ont un cycle de vie et un historique ; supprimer une commande validée ou livrée serait incohérent. | L'API `DELETE` ne supprime que les commandes `draft`. Les autres statuts conservent leur traitement métier existant. |
| Tests | L'environnement de préparation ne possède pas `pdo_sqlite`. | Contrôle syntaxique PHP/Bash effectué ; tests HTTP prêts mais à exécuter localement avec les extensions PHP requises. |

---

## 7. Usage de l'IA

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1 à 5 | ChatGPT | Analyser le projet Gargotte et ajouter une API REST v1. | Adaptée au modèle et aux règles déjà présentes dans le projet. | Lecture du code et `php -l` ; tests HTTP non exécutés ici. |
| 7 à 8 | ChatGPT | Ajouter une v2, les présentateurs et la dépréciation de la v1. | Adaptée aux champs de la table `orders` et à la devise configurée. | `php -l` ; tests HTTP non exécutés ici. |
| 9 | ChatGPT | Rédiger la documentation et les scripts de test. | Adaptée au projet réel ; à compléter avec les réponses HTTP réelles après exécution. | `bash -n`, lecture des fichiers ; `curl` non exécuté ici. |

**Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.**

Le TP propose un `DELETE` générique. Dans Gargotte, une commande possède un historique et des statuts métier. La suppression a donc été limitée aux brouillons (`draft`) pour ne pas effacer une commande déjà validée ou livrée.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Johny-olivier | À compléter par le binôme. | À compléter par le binôme. |
| hectorfresh | À compléter par le binôme. | À compléter par le binôme. |

---

## 9. Bilan

**Trois notions retenues :**

1. Les pages web et l'API doivent partager le même modèle pour éviter de dupliquer les règles et les requêtes SQL.
2. Les codes HTTP indiquent le résultat d'une opération REST : `200`, `201`, `204`, `400`, `404`, etc.
3. Les présentateurs permettent de faire évoluer le format JSON en v2 sans modifier le format conservé par la v1.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Exécuter les scripts d'intégration sur une base SQLite propre, enregistrer les réponses réelles et ajouter une comparaison automatique du contrat JSON v1 avant et après les modifications de la v2.
