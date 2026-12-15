# API REST — Gargotte

Cette API expose les commandes de l'application Gargotte en JSON. Elle possède deux versions : la v1 conserve le format historique du modèle et la v2 présente un format plus stable avec pagination.

## 0. Préparer et lancer le projet

À la racine du projet, vérifiez que PHP possède les extensions `pdo_sqlite`, `mbstring`, `json` et `session`, puis exécutez :

```bash
composer install
php bin/install.php
php -S localhost:8000 -t public public/router.php
```

Le routeur `public/router.php` transmet les URL de l'application à FlightPHP et laisse le serveur servir directement les fichiers CSS, JavaScript et images. Gardez cette commande dans un terminal ouvert pendant les tests.

La base de démonstration contient les comptes `gerant@gargotte.fr` et `admin@gargotte.fr`. Leur mot de passe est `password`. Les scripts de test se connectent automatiquement avec le compte gestionnaire. Ils acceptent les variables `BASE_URL`, `API_EMAIL`, `API_PASSWORD`, `CUSTOMER_ID`, `PRODUCT_ID` et `ORDER_ID` pour adapter les tests.

## 1. Accès et règles générales

L'API utilise la session de l'application. Connectez-vous d'abord à Gargotte, puis transmettez le cookie `gargotte_session` à chaque appel. Les comptes doivent avoir une adresse e-mail vérifiée.

Un utilisateur voit uniquement ses propres commandes. Un gestionnaire ou un administrateur peut consulter toutes les commandes. L'identifiant de l'utilisateur qui crée une commande est récupéré dans la session : il ne doit pas être envoyé dans le JSON.

Les requêtes `POST` et `PUT` attendent `Content-Type: application/json`. Le corps contient le client et les lignes :

```json
{
  "customer_id": 1,
  "lines": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 3, "quantity": 1 }
  ]
}
```

Le total et les prix unitaires sont recalculés à partir des prix enregistrés en base. Le client ne peut pas imposer le total.

Les statuts de commande possibles sont `draft`, `validated`, `delivered` et `cancelled`. Seules les commandes `draft` peuvent être modifiées ou supprimées par cette API. Une commande validée ou livrée doit suivre le cycle métier de l'application, elle n'est donc pas supprimable par `DELETE`.

Exemple de cookie de session :

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders
```

Sans session valide, l'API répond `401`. Une session dont l'adresse e-mail n'est pas vérifiée reçoit `403`.

## 2. Version 1 — `/api/v1`

La v1 renvoie directement les données du modèle. Les noms et types des champs ne sont pas transformés : `status`, `total`, `created_at`, `customer_id`, etc. La liste est un tableau JSON, sans enveloppe.

| Verbe | Route | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v1/orders` | Liste des commandes accessibles | `200`, `401`, `403` |
| GET | `/api/v1/orders/{id}` | Détail d'une commande, avec ses lignes | `200`, `403`, `404` |
| POST | `/api/v1/orders` | Crée un brouillon | `201`, `400`, `401`, `403` |
| PUT | `/api/v1/orders/{id}` | Modifie un brouillon | `200`, `400`, `403`, `404` |
| DELETE | `/api/v1/orders/{id}` | Supprime un brouillon | `204`, `400`, `403`, `404` |

### GET — Liste

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders
```

Réponse `200` :

```json
[
  {
    "id": 3,
    "customer_id": 3,
    "user_id": 3,
    "status": "draft",
    "total": 18,
    "created_at": "2026-12-15 09:40:00",
    "updated_at": "2026-12-15 09:40:00",
    "customer_name": "Rakoto Andriamalala",
    "user_name": "Jean Serveur"
  }
]
```

Quand la liste est vide, la réponse est `[]`, qui est un JSON valide.

### GET — Une commande

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/orders/3
```

Réponse `200` (extrait) :

```json
{
  "id": 3,
  "customer_id": 3,
  "user_id": 3,
  "status": "draft",
  "total": 18,
  "created_at": "2026-12-15 09:40:00",
  "customer_name": "Rakoto Andriamalala",
  "user_name": "Jean Serveur",
  "lines": [
    {
      "id": 5,
      "order_id": 3,
      "product_id": 1,
      "quantity": 3,
      "unit_price": 6,
      "product_name": "Soupe du jour",
      "category_name": "Entrées"
    }
  ]
}
```

### POST — Création

```bash
curl -i -b cookies.txt -X POST http://localhost:8000/api/v1/orders \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"lines":[{"product_id":1,"quantity":2}]}'
```

Réponse `201` (exemple) : l'en-tête `Location` contient l'adresse de la nouvelle commande. Le corps reprend le format v1 d'une commande.

```http
HTTP/1.1 201 Created
Location: /api/v1/orders/13
Content-Type: application/json

{
  "id": 13,
  "customer_id": 1,
  "user_id": 2,
  "status": "draft",
  "total": 12,
  "created_at": "2026-12-15 10:00:00",
  "updated_at": "2026-12-15 10:00:00",
  "customer_name": "Jean Dupont",
  "user_name": "Marie Gérante",
  "lines": [
    { "id": 23, "order_id": 13, "product_id": 1, "quantity": 2, "unit_price": 6, "product_name": "Soupe du jour", "category_name": "Entrées" }
  ]
}
```

### PUT — Modification

```bash
curl -i -b cookies.txt -X PUT http://localhost:8000/api/v1/orders/13 \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"lines":[{"product_id":1,"quantity":3}]}'
```

Réponse `200` (exemple, extrait) :

```json
{
  "id": 13,
  "customer_id": 1,
  "user_id": 2,
  "status": "draft",
  "total": 18,
  "created_at": "2026-12-15 10:00:00",
  "updated_at": "2026-12-15 10:05:00",
  "customer_name": "Jean Dupont",
  "user_name": "Marie Gérante"
}
```

Une commande qui n'est plus au statut `draft` ne peut pas être modifiée (`400`).

### DELETE — Suppression

```bash
curl -i -b cookies.txt -X DELETE http://localhost:8000/api/v1/orders/13
```

Réponse : `HTTP/1.1 204 No Content`, sans corps. Seul un brouillon appartenant à l'utilisateur ou accessible à un gestionnaire peut être supprimé.

### Erreur v1

Toutes les erreurs de la v1 utilisent un message simple :

```json
{ "erreur": "customer_id : Choisissez un client actif." }
```

## 3. Version 2 — `/api/v2`

La v2 conserve les mêmes opérations, le même modèle et les mêmes règles métier, mais change la présentation JSON.

| Verbe | Route | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v2/orders?page=1&limite=10&statut=draft` | Liste filtrée et paginée | `200`, `400`, `401`, `403` |
| GET | `/api/v2/orders/{id}` | Détail d'une commande | `200`, `403`, `404` |
| POST | `/api/v2/orders` | Crée un brouillon | `201`, `400`, `401`, `403` |
| PUT | `/api/v2/orders/{id}` | Modifie un brouillon | `200`, `400`, `403`, `404` |
| DELETE | `/api/v2/orders/{id}` | Supprime un brouillon | `204`, `400`, `403`, `404` |

### Changements du format v2

| Élément | v1 | v2 |
|---|---|---|
| Liste | Tableau JSON direct | Objet `{ "data": [...], "meta": {...} }` |
| Date | `created_at` | `date_commande` |
| Montant | `total: 18` | `montant: { "valeur": 18, "devise": "EUR" }` |
| Statut | `status` | `statut` |
| Pagination | Aucune | `page`, `limite`, `total` dans `meta` |
| Filtre | Aucun | Paramètre facultatif `statut` |
| Erreur | Message simple | Code, message et détails par champ |

Le champ `date_commande` est construit à partir de `created_at`, car le schéma Gargotte ne possède pas de champ `date_cmd`. Le code devise par défaut est `EUR` ; il peut être configuré avec `app.devise_code` dans `app/config/config.php`.

### GET — Liste avec pagination et filtre

```bash
curl -i -b cookies.txt \
  'http://localhost:8000/api/v2/orders?page=1&limite=5&statut=draft'
```

Réponse `200` :

```json
{
  "data": [
    {
      "id": 3,
      "client": { "id": 3, "nom": "Rakoto Andriamalala" },
      "utilisateur": "Jean Serveur",
      "statut": "draft",
      "montant": { "valeur": 18, "devise": "EUR" },
      "date_commande": "2026-12-15 09:40:00",
      "date_modification": "2026-12-15 09:40:00"
    }
  ],
  "meta": { "page": 1, "limite": 5, "total": 1 }
}
```

`page` commence à 1. `limite` vaut 10 par défaut et est limitée entre 1 et 100. Les valeurs possibles de `statut` sont `draft`, `validated`, `delivered` et `cancelled`.

### GET — Une commande

```bash
curl -i -b cookies.txt http://localhost:8000/api/v2/orders/3
```

Réponse `200` :

```json
{
  "data": {
    "id": 3,
    "client": { "id": 3, "nom": "Rakoto Andriamalala" },
    "utilisateur": "Jean Serveur",
    "statut": "draft",
    "montant": { "valeur": 18, "devise": "EUR" },
    "date_commande": "2026-12-15 09:40:00",
    "date_modification": "2026-12-15 09:40:00",
    "lignes": [
      {
        "id": 5,
        "produit_id": 1,
        "produit": "Soupe du jour",
        "categorie": "Entrées",
        "quantite": 3,
        "prix_unitaire": { "valeur": 6, "devise": "EUR" }
      }
    ]
  }
}
```

### POST — Création

```bash
curl -i -b cookies.txt -X POST http://localhost:8000/api/v2/orders \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"lines":[{"product_id":1,"quantity":2}]}'
```

Réponse `201` (exemple, extrait) :

```http
HTTP/1.1 201 Created
Location: /api/v2/orders/13
Content-Type: application/json

{
  "data": {
    "id": 13,
    "client": { "id": 1, "nom": "Jean Dupont" },
    "utilisateur": "Marie Gérante",
    "statut": "draft",
    "montant": { "valeur": 12, "devise": "EUR" },
    "date_commande": "2026-12-15 10:00:00",
    "date_modification": "2026-12-15 10:00:00"
  }
}
```

### PUT — Modification

```bash
curl -i -b cookies.txt -X PUT http://localhost:8000/api/v2/orders/13 \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"lines":[{"product_id":1,"quantity":3}]}'
```

Réponse `200` (exemple, extrait) :

```json
{
  "data": {
    "id": 13,
    "client": { "id": 1, "nom": "Jean Dupont" },
    "utilisateur": "Marie Gérante",
    "statut": "draft",
    "montant": { "valeur": 18, "devise": "EUR" },
    "date_commande": "2026-12-15 10:00:00",
    "date_modification": "2026-12-15 10:05:00"
  }
}
```

### DELETE — Suppression

```bash
curl -i -b cookies.txt -X DELETE http://localhost:8000/api/v2/orders/13
```

Réponse : `HTTP/1.1 204 No Content`, sans corps.

### Erreur v2

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données envoyées sont invalides.",
    "champs": {
      "customer_id": "Choisissez un client actif.",
      "lines": "Ajoutez au moins une ligne de commande."
    }
  }
}
```

Une route inconnue renvoie `404` JSON. Une méthode non autorisée renvoie `405` JSON avec l'en-tête `Allow`.

## 4. Codes HTTP

| Code | Signification |
|---|---|
| `200` | Lecture ou modification réussie |
| `201` | Commande créée ; en-tête `Location` présent |
| `204` | Brouillon supprimé ; corps vide |
| `400` | JSON ou données invalides, ou action non permise par l'état métier |
| `401` | Session absente ou expirée |
| `403` | Adresse e-mail non vérifiée ou accès interdit à la commande |
| `404` | Commande ou route introuvable |
| `405` | Méthode HTTP non autorisée |
| `500` | Erreur interne, sans détail technique dans la réponse |

## 5. Dépréciation et retrait de la v1

La dépréciation est annoncée dans le code à la date de réalisation du TP, le **15 décembre 2026**. Lorsqu'une réponse v1 est envoyée, les en-têtes suivants sont ajoutés :

```http
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

La date de retrait prévue (`Sunset`) est le **30 juin 2027 à 23:59:59 GMT**. La v1 reste disponible jusque-là afin de laisser le temps aux clients existants de migrer.

## 6. Migration d'un client v1 vers v2

1. Remplacer `/api/v1/orders` par `/api/v2/orders`.
2. Lire la liste dans la propriété `data` et la pagination dans `meta`.
3. Remplacer `total` par `montant.valeur` et utiliser `montant.devise`.
4. Remplacer `status` par `statut` et `created_at` par `date_commande`.
5. Adapter le traitement des erreurs à `erreur.code`, `erreur.message` et `erreur.champs`.
