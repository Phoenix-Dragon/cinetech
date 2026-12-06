# 🎬 CinéTech

Plateforme de catalogue de films développée avec **Symfony 8** dans le cadre des modules *PHP Framework Symfony* et *Maintenance Applicative (TMA)* — B2 EPSI Toulouse.

**Version actuelle :** v1.1.0
**Équipe :** [À COMPLÉTER : Nom 1] · [À COMPLÉTER : Nom 2]

---

## ✨ Fonctionnalités

| Domaine | Fonctionnalités |
|---|---|
| Catalogue | Liste des films avec recherche par titre, fiche détail, catégories |
| Administration (`ROLE_ADMIN`) | Ajout, modification et suppression de films ; gestion des catégories |
| Comptes | Inscription, connexion, déconnexion (mots de passe hachés) |
| Avis (`ROLE_USER`) | Publication d'une note (1 à 5) et d'un commentaire sur chaque film |
| **Watchlist (v1.1.0)** | Liste personnelle « À voir / Déjà vu », ajout et changement de statut sans rechargement, note personnelle, filtres |
| Module legacy | Rapport `/legacy/rapport` (badges, moyennes, tarifs) corrigé et couvert par des tests |

---

## 🧰 Prérequis

- **PHP 8.4** ou supérieur (extensions `ctype`, `iconv`, `pdo_mysql`, `intl`)
- **Composer 2**
- **Symfony CLI** — https://symfony.com/download
- **MySQL 8** (Laragon, XAMPP, Docker…)

Vérifier l'environnement :

```bash
symfony check:requirements
```

---

## 🚀 Installation

### 1. Cloner le projet et installer les dépendances

```bash
git clone https://github.com/Phoenix-Dragon/cinetech.git
cd cinetech
composer install
```

### 2. Configurer la base de données

Créer un fichier **`.env.local`** à la racine (il n'est jamais envoyé sur Git) et y renseigner l'accès MySQL :

```dotenv
# Laragon (root sans mot de passe)
DATABASE_URL="mysql://root:@127.0.0.1:3306/cinetech?serverVersion=8.0.30&charset=utf8mb4"

# Docker / Linux (root:root)
# DATABASE_URL="mysql://root:root@127.0.0.1:3306/cinetech?serverVersion=8.0.30&charset=utf8mb4"
```

### 3. Créer la base, exécuter les migrations et charger le jeu d'essai

```bash
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate -n
symfony console doctrine:fixtures:load -n
```

Le jeu d'essai crée 5 catégories, 30 films, 2 comptes de test et une watchlist de démonstration.

### 4. Lancer le serveur

```bash
symfony server:start -d
```

L'application est disponible sur **https://127.0.0.1:8000/catalogue**.

---

## 👤 Comptes de test

| Rôle | Email | Mot de passe | Droits |
|---|---|---|---|
| Administrateur | `admin@cinetech.fr` | `admin123` | Gestion du catalogue et des catégories + droits membre |
| Membre | `user@cinetech.fr` | `user123` | Avis, watchlist |

> ⚠️ Comptes réservés au développement. Ne jamais utiliser ces mots de passe en production.

---

## 🧪 Tests

### Préparer la base de test (une seule fois)

L'environnement de test utilise une base séparée `cinetech_test` : la base de développement n'est jamais modifiée.

```bash
symfony console doctrine:database:create --env=test
symfony console doctrine:migrations:migrate --env=test -n
symfony console doctrine:fixtures:load --env=test -n
```

### Lancer la suite

```bash
php bin/phpunit
```

| Fichier | Type | Couverture |
|---|---|---|
| `tests/Service/LegacyBoxOfficeServiceTest.php` | Unitaire | Badges, moyennes (notes `null`, liste vide), tarifs (limites 17/18 et 64/65 ans, cumul abonné) |
| `tests/Controller/LegacyReportControllerTest.php` | Fonctionnel | `/legacy/rapport` en 200 avec les bons chiffres |
| `tests/Controller/MovieControllerTest.php` | Fonctionnel | Catalogue 200, fiche 200 / 404, suppression en GET → 405, accès anonyme → login, membre → 403, formulaire invalide → 422, échappement XSS |
| `tests/Controller/WatchlistControllerTest.php` | Fonctionnel | Accès anonyme → login, watchlist du membre 200, anti-IDOR → 403, jeton CSRF obligatoire |

> Si des tests échouent après de nombreuses exécutions, rechargez le jeu d'essai de test : `symfony console doctrine:fixtures:load --env=test -n`

### Audit de sécurité des dépendances

```bash
composer audit
```

---

## 🗺️ Routes principales

| URL | Accès | Description |
|---|---|---|
| `/catalogue` | Public | Catalogue (`?search=` pour rechercher) |
| `/catalogue/{id}` | Public (avis : membre) | Fiche film + avis |
| `/catalogue/nouveau` | Admin | Ajouter un film |
| `/catalogue/{id}/modifier` | Admin | Modifier un film |
| `/catalogue/{id}/supprimer` | Admin, POST + CSRF | Supprimer un film |
| `/category` | Admin | Gestion des catégories |
| `/ma-watchlist` | Membre | Ma watchlist (`?statut=a_voir` ou `vu`) |
| `/login` · `/register` · `/logout` | Public | Authentification |
| `/api/catalogue` | Public | Catalogue au format JSON |
| `/legacy/rapport` | Public | Rapport du module legacy |

---

## 🔒 Sécurité

- Validation serveur systématique avec les attributs `#[Assert\...]` sur les entités
- Contrôle d'accès avec `#[IsGranted]` et la hiérarchie de rôles `ROLE_ADMIN` → `ROLE_USER`
- Protection CSRF sur tous les formulaires et appels asynchrones ; suppressions en `POST` uniquement (405 en GET)
- Anti-IDOR : le propriétaire est toujours fixé côté serveur (`$this->getUser()`) et vérifié avant toute modification (403)
- Échappement automatique Twig contre le XSS
- Requêtes Doctrine paramétrées contre l'injection SQL
- Mots de passe hachés (algorithme `auto` : bcrypt / argon2id)

---

## 🌿 Workflow Git

| Branche | Rôle |
|---|---|
| `main` | Version stable (production) |
| `develop` | Intégration des fonctionnalités |
| `feature/XX-...` | Nouvelle fonctionnalité (ex. `feature/10-watchlist`) |
| `fix/issue-XX-...` | Correctif depuis `develop` |
| `hotfix/issue-XX-...` | Correctif urgent depuis `main` |

- Chaque branche est intégrée par **Pull Request** relue par l'autre membre du binôme.
- Les PR contiennent `Closes #XX` pour lier et fermer l'issue correspondante.
- Les commits suivent la convention **Conventional Commits** : `feat(...)`, `fix(...)`, `test(...)`, `docs(...)`.

### Versions (SemVer)

| Version | Contenu |
|---|---|
| v1.0.1 | Correctifs : module legacy, sécurité (CSRF, IDOR, XSS), performances (N+1), dépendances |
| v1.1.0 | Watchlist personnelle, filtres, maintenance préventive |
| v2.0.0 | *(à venir)* Billetterie en ligne, QR Code, abonnement VIP |

---

## 📄 Documentation

Le **Dossier Unifié** (cadrage TMA, conception, sécurité, tests, plan de maintenance) se trouve à la racine du dépôt : `Dossier_Unifie_CineTech.pdf`.
