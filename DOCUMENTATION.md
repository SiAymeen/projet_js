# Système de Réservation Hôtelière — Documentation Complète

**Université** : TEK-UP University  
**Groupe** : Zaineb Ben Dhaw · Aymen Dridi  
**Année** : 2025 / 2026  
**Stack** : PHP (pur) · MySQL / MariaDB · HTML5 / CSS3 · JavaScript (Vanilla)

---

## Table des matières

1. [Présentation du projet](#1-présentation-du-projet)
2. [Architecture du projet](#2-architecture-du-projet)
3. [Structure des fichiers](#3-structure-des-fichiers)
4. [Base de données](#4-base-de-données)
5. [Modules backend](#5-modules-backend)
6. [Référence API complète](#6-référence-api-complète)
7. [Sécurité](#7-sécurité)
8. [Installation](#8-installation)
9. [Guide de test](#9-guide-de-test)
10. [Exemples d'appels JavaScript](#10-exemples-dappels-javascript)

---

## 1. Présentation du projet

Ce projet est une application web de gestion hôtelière développée dans le cadre d'un projet universitaire. Elle permet à des clients de consulter un catalogue de chambres, de créer un compte, de se connecter, de réserver une chambre sur une période donnée et de suivre leurs réservations via un tableau de bord personnel.

### Objectifs

| Cible | Objectif |
|-------|----------|
| Client | Accès 24h/24 au catalogue, réservation en quelques clics |
| Hôtel | Éviter les surréservations, moderniser la gestion |
| Technique | API REST légère, sécurisée, sans framework |

### Acteur unique

Le système ne gère qu'un seul type d'acteur : **le Client**, visiteur du site qui peut s'inscrire, se connecter, réserver et consulter son historique.

---

## 2. Architecture du projet

Le backend est organisé en quatre couches distinctes :

```
Navigateur (fetch / AJAX)
        │
        ▼
   router.php  ──── point d'entrée unique, dispatch par route
        │
        ▼
   api/*.php   ──── contrôleurs (auth, rooms, reservations, dashboard)
        │
        ▼
 includes/*.php ─── services partagés (db, response, validator, auth_middleware)
        │
        ▼
   MySQL / MariaDB ── 3 tables : utilisateurs, chambres, reservations
```

Chaque requête HTTP arrive sur le fichier concerné (ou via `router.php`), passe par la validation et le middleware d'authentification si nécessaire, puis interroge la base de données via PDO et retourne une réponse JSON.

---

## 3. Structure des fichiers

```
hotel_backend/
│
├── router.php                     ← point d'entrée unique (optionnel)
│
├── config/
│   └── database.php               ← constantes de connexion MySQL
│
├── includes/
│   ├── db.php                     ← connexion PDO (singleton)
│   ├── response.php               ← helpers send_success() / send_error()
│   ├── validator.php              ← validation et assainissement des entrées
│   └── auth_middleware.php        ← gestion des sessions PHP
│
├── api/
│   ├── auth.php                   ← inscription, connexion, déconnexion
│   ├── rooms.php                  ← catalogue des chambres
│   ├── reservations.php           ← créer / vérifier / annuler une réservation
│   └── dashboard.php              ← historique personnel de l'utilisateur
│
├── sql/
│   └── schema.sql                 ← création des tables + données de démonstration
│
└── test.html                      ← console de test visuelle (navigateur)
```

---

## 4. Base de données

### Schéma relationnel

La base de données `hotel_reservation` contient trois tables liées par des clés étrangères.

#### Table `utilisateurs`

| Champ | Type | Contrainte |
|-------|------|-----------|
| `id` | INT | Clé primaire, AUTO_INCREMENT |
| `nom` | VARCHAR(100) | NOT NULL |
| `email` | VARCHAR(150) | UNIQUE, NOT NULL |
| `mot_de_passe` | VARCHAR(255) | Haché bcrypt |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP |

#### Table `chambres`

| Champ | Type | Contrainte |
|-------|------|-----------|
| `id` | INT | Clé primaire, AUTO_INCREMENT |
| `numero` | VARCHAR(10) | UNIQUE |
| `type` | VARCHAR(50) | standard / double / suite |
| `prix` | DECIMAL(10,2) | NOT NULL |
| `statut` | ENUM | `disponible` ou `occupee` |
| `photo_url` | VARCHAR(255) | Nullable |
| `description` | TEXT | Nullable |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP |

#### Table `reservations`

| Champ | Type | Contrainte |
|-------|------|-----------|
| `id` | INT | Clé primaire, AUTO_INCREMENT |
| `id_utilisateur` | INT | Clé étrangère → `utilisateurs.id` |
| `id_chambre` | INT | Clé étrangère → `chambres.id` |
| `date_arrivee` | DATE | NOT NULL |
| `date_depart` | DATE | NOT NULL |
| `statut` | ENUM | `en_cours` / `terminee` / `annulee` |
| `created_at` | DATETIME | DEFAULT CURRENT_TIMESTAMP |

> **Contrainte** : `date_depart > date_arrivee` est vérifiée à la fois au niveau SQL (`CHECK`) et au niveau PHP.

### Données de démonstration

Le fichier `schema.sql` insère automatiquement 6 chambres de test :

| Numéro | Type | Prix | Statut |
|--------|------|------|--------|
| 101 | standard | 80 TND | disponible |
| 102 | standard | 80 TND | disponible |
| 201 | double | 120 TND | disponible |
| 202 | double | 120 TND | **occupee** |
| 301 | suite | 200 TND | disponible |
| 302 | suite | 250 TND | disponible |

---

## 5. Modules backend

### `config/database.php`

Définit quatre constantes utilisées par `db.php` :

```php
define('DB_HOST',    'localhost');
define('DB_NAME',    'hotel_reservation');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
```

Modifiez ces valeurs selon votre environnement avant tout déploiement.

---

### `includes/db.php`

Fournit la fonction `get_db() : PDO` qui retourne une connexion PDO unique (pattern Singleton). Les options PDO configurées :

- `ERRMODE_EXCEPTION` : les erreurs SQL lèvent des exceptions PHP
- `FETCH_ASSOC` : les résultats sont des tableaux associatifs
- `EMULATE_PREPARES = false` : les requêtes préparées sont réelles (protection maximale contre les injections SQL)

---

### `includes/response.php`

Trois fonctions utilitaires pour uniformiser toutes les réponses :

```php
send_json(bool $success, string $message, array $data, int $code)
send_success(string $message, array $data, int $code = 200)
send_error(string $message, int $code = 400)
```

Toutes les réponses suivent le format JSON :

```json
{
  "success": true,
  "message": "Description lisible",
  "...": "données supplémentaires"
}
```

---

### `includes/validator.php`

Fonctions de validation des données reçues :

| Fonction | Description |
|----------|-------------|
| `get_json_body()` | Lit et décode le corps JSON de la requête |
| `validate_required(array, array)` | Vérifie que les champs obligatoires sont présents |
| `validate_email(string)` | Vérifie le format d'un e-mail |
| `validate_password(string)` | Vérifie qu'un mot de passe fait au moins 8 caractères |
| `validate_date(string)` | Vérifie le format `YYYY-MM-DD` |

---

### `includes/auth_middleware.php`

Gestion complète des sessions PHP sécurisées :

| Fonction | Description |
|----------|-------------|
| `start_session()` | Démarre la session avec les paramètres sécurisés (`httponly`, `samesite=Strict`) |
| `require_auth()` | Retourne l'ID utilisateur ou envoie une erreur 401 |
| `login_user(int, string)` | Ouvre une session et régénère l'ID (anti-fixation) |
| `logout_user()` | Détruit la session |
| `current_user()` | Retourne `['id', 'nom']` ou `null` |

---

### `api/auth.php`

Gère toutes les opérations liées à l'identité de l'utilisateur.

**Logique d'inscription** : validation → unicité e-mail → `password_hash` bcrypt → insertion → session automatique.

**Logique de connexion** : récupération par e-mail → `password_verify` → session → réponse. Le message d'erreur est volontairement générique pour ne pas révéler si l'e-mail existe.

---

### `api/rooms.php`

Expose le catalogue des chambres en lecture seule. Supporte un filtre optionnel par statut (`disponible` / `occupee`) et l'accès au détail d'une chambre par son ID.

---

### `api/reservations.php`

Contient la logique métier principale :

- **Vérification de disponibilité** : utilise la formule de chevauchement de dates — deux périodes se chevauchent si `arrivee_A < depart_B ET depart_A > arrivee_B`.
- **Création** : vérifie l'authentification, valide les dates, appelle `is_available()`, insère la réservation et met à jour le statut de la chambre en `occupee`.
- **Annulation** : vérifie que la réservation appartient à l'utilisateur connecté, la passe en `annulee`, et remet la chambre en `disponible` si aucune autre réservation active ne la concerne.

---

### `api/dashboard.php`

Retourne l'historique complet des réservations de l'utilisateur connecté, avec une jointure sur la table `chambres` pour inclure les informations de la chambre. Met également à jour automatiquement les réservations dont la date de départ est passée (`en_cours` → `terminee`).

---

## 6. Référence API complète

> **Format** : toutes les réponses sont `Content-Type: application/json`.  
> **Sessions** : les requêtes du navigateur doivent inclure `credentials: 'include'` pour transmettre les cookies de session.

---

### Authentification — `api/auth.php`

#### `POST ?action=register` — Inscription

**Corps JSON :**
```json
{
  "nom": "Ali Ben Salem",
  "email": "ali@mail.com",
  "mot_de_passe": "secret123"
}
```

**Réponse 201 (succès) :**
```json
{
  "success": true,
  "message": "Compte créé avec succès.",
  "user": { "id": 1, "nom": "Ali Ben Salem", "email": "ali@mail.com" }
}
```

**Erreurs possibles :**

| Code | Cause |
|------|-------|
| 422 | Champ manquant, e-mail invalide, mot de passe < 8 caractères |
| 409 | E-mail déjà utilisé |

---

#### `POST ?action=login` — Connexion

**Corps JSON :**
```json
{
  "email": "ali@mail.com",
  "mot_de_passe": "secret123"
}
```

**Réponse 200 (succès) :**
```json
{
  "success": true,
  "message": "Connexion réussie.",
  "user": { "id": 1, "nom": "Ali Ben Salem", "email": "ali@mail.com" }
}
```

| Code | Cause |
|------|-------|
| 401 | E-mail ou mot de passe incorrect |

---

#### `POST ?action=logout` — Déconnexion

Aucun corps requis. Détruit la session côté serveur.

**Réponse 200 :**
```json
{ "success": true, "message": "Déconnexion réussie." }
```

---

#### `GET ?action=me` — Utilisateur connecté

**Réponse 200 :**
```json
{
  "success": true,
  "message": "Utilisateur connecté.",
  "user": { "id": 1, "nom": "Ali Ben Salem" }
}
```

| Code | Cause |
|------|-------|
| 401 | Aucune session active |

---

### Chambres — `api/rooms.php`

#### `GET` — Liste des chambres

Paramètre optionnel : `?statut=disponible` ou `?statut=occupee`

**Réponse 200 :**
```json
{
  "success": true,
  "message": "Liste des chambres récupérée.",
  "total": 6,
  "chambres": [
    {
      "id": 1,
      "numero": "101",
      "type": "standard",
      "prix": "80.00",
      "statut": "disponible",
      "photo_url": null,
      "description": "Chambre standard avec vue sur jardin",
      "created_at": "2026-05-09 14:22:11"
    }
  ]
}
```

---

#### `GET ?id=X` — Détail d'une chambre

**Réponse 200 :** même structure qu'un élément du tableau ci-dessus.

| Code | Cause |
|------|-------|
| 404 | Chambre introuvable |

---

### Réservations — `api/reservations.php` *(authentification requise)*

#### `GET ?action=check` — Vérifier la disponibilité

Paramètres : `&id_chambre=1&date_arrivee=2025-08-01&date_depart=2025-08-05`

**Réponse 200 :**
```json
{
  "success": true,
  "message": "Vérification effectuée.",
  "disponible": true
}
```

---

#### `POST ?action=create` — Créer une réservation

> Nécessite d'être connecté.

**Corps JSON :**
```json
{
  "id_chambre": 1,
  "date_arrivee": "2025-08-01",
  "date_depart": "2025-08-05"
}
```

**Réponse 201 (succès) :**
```json
{
  "success": true,
  "message": "Réservation créée avec succès.",
  "reservation": {
    "id": 1,
    "id_chambre": 1,
    "date_arrivee": "2025-08-01",
    "date_depart": "2025-08-05"
  }
}
```

| Code | Cause |
|------|-------|
| 401 | Non connecté |
| 404 | Chambre introuvable |
| 409 | Chambre déjà réservée sur cette période |
| 422 | Dates invalides ou passées |

---

#### `POST ?action=cancel&id=X` — Annuler une réservation

> Nécessite d'être connecté et propriétaire de la réservation.

**Réponse 200 :**
```json
{ "success": true, "message": "Réservation annulée." }
```

| Code | Cause |
|------|-------|
| 404 | Réservation introuvable ou non autorisée |
| 409 | Déjà annulée |

---

### Tableau de bord — `api/dashboard.php` *(authentification requise)*

#### `GET` — Historique personnel

Paramètre optionnel : `?statut=en_cours` / `terminee` / `annulee`

**Réponse 200 :**
```json
{
  "success": true,
  "message": "Historique récupéré.",
  "total": 2,
  "reservations": [
    {
      "reservation_id": 1,
      "date_arrivee": "2025-08-01",
      "date_depart": "2025-08-05",
      "reservation_statut": "en_cours",
      "reservee_le": "2026-05-09 15:00:00",
      "chambre_id": 1,
      "chambre_numero": "101",
      "chambre_type": "standard",
      "chambre_prix": "80.00",
      "chambre_photo": null
    }
  ]
}
```

---

## 7. Sécurité

| Menace | Contre-mesure |
|--------|--------------|
| Injection SQL | Requêtes PDO préparées (`EMULATE_PREPARES = false`) sur toutes les requêtes |
| Mots de passe en clair | Hachage `bcrypt` via `password_hash()` / `password_verify()` |
| Fixation de session | `session_regenerate_id(true)` à chaque connexion |
| Vol de cookie | `httponly = true` (inaccessible via JavaScript) |
| CSRF basique | `samesite = Strict` sur les cookies de session |
| Accès non autorisé | `require_auth()` sur toutes les routes privées |
| Exposition des erreurs | Messages d'erreur génériques, aucun détail interne exposé |
| Énumération d'e-mails | Message identique que l'e-mail existe ou non (`login`) |

---

## 8. Installation

### Prérequis

- XAMPP ou WAMP installé (Apache + PHP 7.4+ + MySQL)
- Un navigateur moderne

### Étapes

**1.** Décompressez `hotel_backend.zip` dans le dossier `htdocs` de XAMPP :

```
C:\xampp\htdocs\hotel_backend\
```

**2.** Démarrez Apache et MySQL depuis le panneau de contrôle XAMPP.

**3.** Ouvrez phpMyAdmin : `http://localhost/phpmyadmin`

**4.** Créez une nouvelle base de données nommée `hotel_reservation` (interclassement : `utf8mb4_unicode_ci`).

**5.** Importez le fichier SQL : onglet **Importer** → sélectionnez `sql/schema.sql` → cliquez **Exécuter**.

**6.** Vérifiez la configuration dans `config/database.php` (par défaut : `root` sans mot de passe, convient à XAMPP).

**7.** Testez l'API dans le navigateur :

```
http://localhost/hotel_backend/api/rooms.php
```

Vous devez voir la liste JSON des 6 chambres. Le backend est opérationnel.

---

## 9. Guide de test

### Via `test.html` (recommandé)

Ouvrez dans le navigateur :

```
http://localhost/hotel_backend/test.html
```

La console de test propose tous les endpoints dans la barre latérale. Cliquez sur une route, remplissez les champs et cliquez **Envoyer la requête**. La réponse JSON apparaît avec coloration syntaxique.

**Ordre de test recommandé :**

| Étape | Route | Action |
|-------|-------|--------|
| 1 | `register` | Créez un compte avec nom, e-mail, mot de passe |
| 2 | `me` | Vérifiez que la session est ouverte |
| 3 | `liste chambres` | Consultez les 6 chambres disponibles |
| 4 | `détail chambre` | Entrez `id = 1` pour voir la chambre 101 |
| 5 | `disponibilité` | Choisissez la chambre 1 et des dates futures |
| 6 | `créer réservation` | Réservez la chambre sur ces dates |
| 7 | `dashboard` | Vérifiez que la réservation apparaît |
| 8 | `annuler` | Entrez l'ID de la réservation créée |
| 9 | `logout` | Fermez la session |
| 10 | `dashboard` | Vérifiez que la réponse est bien 401 |

### Via le navigateur (routes GET uniquement)

| URL | Description |
|-----|-------------|
| `/api/rooms.php` | Toutes les chambres |
| `/api/rooms.php?statut=disponible` | Chambres disponibles |
| `/api/rooms.php?id=1` | Détail chambre 101 |
| `/api/reservations.php?action=check&id_chambre=1&date_arrivee=2025-08-01&date_depart=2025-08-05` | Vérifier disponibilité |

### Via Postman

1. Téléchargez Postman sur [postman.com/downloads](https://www.postman.com/downloads)
2. Activez **"Send cookies"** (icône cookie en haut à droite) pour conserver la session entre les requêtes
3. Configurez les requêtes POST avec : méthode `POST`, en-tête `Content-Type: application/json`, corps en mode **raw JSON**

---

## 10. Exemples d'appels JavaScript

Ces exemples sont utilisables directement depuis le front-end (fichiers HTML servis par le même serveur Apache).

```js
// ── Inscription ──────────────────────────────────────────────
const res = await fetch('api/auth.php?action=register', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  credentials: 'include',
  body: JSON.stringify({
    nom: 'Ali Ben Salem',
    email: 'ali@mail.com',
    mot_de_passe: 'secret123'
  })
});
const data = await res.json();
console.log(data);

// ── Connexion ────────────────────────────────────────────────
await fetch('api/auth.php?action=login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  credentials: 'include',
  body: JSON.stringify({ email: 'ali@mail.com', mot_de_passe: 'secret123' })
});

// ── Liste des chambres disponibles ───────────────────────────
const rooms = await fetch('api/rooms.php?statut=disponible', {
  credentials: 'include'
});
const { chambres } = await rooms.json();

// ── Vérifier disponibilité ───────────────────────────────────
const check = await fetch(
  'api/reservations.php?action=check&id_chambre=1&date_arrivee=2025-08-01&date_depart=2025-08-05',
  { credentials: 'include' }
);
const { disponible } = await check.json();

// ── Créer une réservation ────────────────────────────────────
await fetch('api/reservations.php?action=create', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  credentials: 'include',
  body: JSON.stringify({
    id_chambre: 1,
    date_arrivee: '2025-08-01',
    date_depart: '2025-08-05'
  })
});

// ── Tableau de bord ──────────────────────────────────────────
const dash = await fetch('api/dashboard.php', { credentials: 'include' });
const { reservations } = await dash.json();

// ── Annuler une réservation ──────────────────────────────────
await fetch('api/reservations.php?action=cancel&id=1', {
  method: 'POST',
  credentials: 'include'
});

// ── Déconnexion ──────────────────────────────────────────────
await fetch('api/auth.php?action=logout', {
  method: 'POST',
  credentials: 'include'
});
```

---

*Documentation générée le 09/05/2026 — Projet Système de Réservation Hôtelière — TEK-UP University*
