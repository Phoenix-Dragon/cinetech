# Plan de maintenance — CinéTech

Ce document est le **Plan d'Assurance Qualité (PAQ) simplifié** du contrat de Tierce Maintenance Applicative (TMA) de CinéTech.
Il fixe les règles communes à toute intervention sur le code : qualification des demandes, engagements de service, workflow Git et critères de validation.

**Référente métier :** Claire Moreau — Responsable Exploitation & Marketing
**Équipe TMA :** Aurélien DESUMEUR · Arthur PROST
**Version applicative actuelle :** v1.1.0

---

## 1. Périmètre

| Couvert par la TMA | Hors périmètre (infogérance) |
|---|---|
| Code source Symfony (contrôleurs, entités, services, templates) | Serveurs, système d'exploitation, réseau |
| Dépendances Composer et leurs failles de sécurité | Sauvegardes et supervision de l'infrastructure |
| Schéma de base de données (migrations Doctrine) et données applicatives | Hébergement et noms de domaine |

---

## 2. Engagements de service (SLA)

| Priorité | Situation type | GTI (prise en charge) | GTR (rétablissement) |
|---|---|---|---|
| **P0** — Immédiat | Production à l'arrêt, faille de sécurité critique, pic de trafic imminent | < 1 h | < 4 h |
| **P1** — Court terme | Fonctionnalité importante dégradée, faille non critique | < 1 jour ouvré | Prochain lot PATCH |
| **P2** — Planifié | Bug contournable, évolution demandée | Sprint suivant | Prochain lot MINOR |
| **P3** — Roadmap | Évolution structurante | Comité de pilotage | Lot MAJOR |

**Règle :** tout correctif palliatif (contournement d'urgence) ouvre obligatoirement un ticket de correction définitive.

---

## 3. Qualification d'un ticket

### 3.1 Type de maintenance (ISO/IEC 14764)

| Type | Objectif | Exemple CinéTech |
|---|---|---|
| **Corrective** | Corriger un dysfonctionnement avéré | Erreur 500 sur le rapport legacy |
| **Évolutive** | Ajouter ou modifier une fonctionnalité | Watchlist personnelle |
| **Adaptative** | Rester compatible avec l'environnement | Migration PHP 8.2 → 8.4 |
| **Préventive** | Améliorer la maintenabilité, anticiper les pannes | Ajout de tests PHPUnit, refactoring |

### 3.2 Sévérité (impact technique)

| Sévérité | Définition |
|---|---|
| **Bloquante** | Crash (500), faille de sécurité exploitable, perte de données |
| **Majeure** | Dégradation forte (lenteur, faille non critique) |
| **Mineure** | Bug contournable, erreur de calcul d'affichage |
| **Cosmétique** | Faute de frappe, défaut d'alignement |

La **priorité** combine la sévérité et le contexte métier : une coquille cosmétique peut devenir P1 si elle touche le tunnel de réservation.

### 3.3 Labels et milestones GitHub

- **Labels de type :** Corrective, Évolutive, Adaptative, Préventive
- **Labels de sévérité :** Bloquante, Majeure, Mineure, Cosmétique
- **Labels de priorité :** P0, P1, P2, P3
- **Milestones :** `v1.0.1` (Hotfix), `v1.1.0` (Évolutif), `v2.0.0` (Refonte)

---

## 4. Lotissement — Semantic Versioning

| Lot | Contenu | Déploiement |
|---|---|---|
| **PATCH** `vX.Y.Z+1` | Correctifs de bugs et patchs de sécurité | Immédiat |
| **MINOR** `vX.Y+1.0` | Évolutions rétrocompatibles, maintenance adaptative et préventive | Fin de sprint |
| **MAJOR** `vX+1.0.0` | Changements incompatibles (refonte) | Planifié avec le client |

---

## 5. Workflow Git

| Branche | Rôle | Créée depuis | Fusionnée dans |
|---|---|---|---|
| `main` | Reflet exact de la production | — | — |
| `develop` | Intégration de la prochaine version | `main` | `main` (release) |
| `feature/XX-nom` | Nouvelle fonctionnalité | `develop` | `develop` |
| `fix/issue-XX-nom` | Correctif planifié | `develop` | `develop` |
| `hotfix/issue-XX-nom` | Correctif urgent en production | `main` | `main` puis `develop` |

**Conventions :**
- Commits au format **Conventional Commits** : `feat(scope): ...`, `fix(scope): ...`, `test(scope): ...`, `docs: ...`, `style(scope): ...`
- Chaque Pull Request est **relue et approuvée par l'autre membre du binôme** avant fusion.
- La description de la PR contient **`Closes #XX`** pour lier et fermer automatiquement l'issue.

---

## 6. Workflow de traitement d'un ticket

| # | Étape | Colonne Kanban |
|---|---|---|
| 1 | Le ticket est qualifié (type, sévérité, priorité, milestone) | Backlog → **Ready** |
| 2 | Un membre s'assigne le ticket et crée sa branche dédiée | **In Progress** |
| 3 | **Reproduction** fiable du scénario en local | In Progress |
| 4 | **Diagnostic** de la cause racine : `symfony server:log`, Web Profiler (onglets Exception, Logs, Doctrine) | In Progress |
| 5 | **Correctif** de la cause profonde + **test de non-régression** PHPUnit | In Progress |
| 6 | Ouverture de la PR (`Closes #XX`), relecture, tests au vert | **Review / QA** |
| 7 | Fusion de la PR, fermeture automatique de l'issue | **Done** |

---

## 7. Definition of Done (DoD)

Un ticket ne passe en **Done** que si **toutes** les cases sont cochées :

- [ ] Branche dédiée créée depuis `develop` (ou `main` pour un hotfix)
- [ ] Cause racine identifiée et documentée (journal RCA pour les bugs)
- [ ] Au moins un test PHPUnit couvre la règle métier ou la route concernée
- [ ] `php bin/phpunit` : **100 % au vert (OK)**, et le test échoue bien si la règle est cassée
- [ ] `composer audit` : aucune vulnérabilité connue
- [ ] Contrôles de sécurité respectés : `#[Assert]`, `#[IsGranted]`, jeton CSRF, contrôle propriétaire, pas de `|raw` sur des données utilisateur
- [ ] Pull Request relue et approuvée par le binôme
- [ ] README mis à jour si l'installation ou l'utilisation change

---

## 8. Commandes de contrôle qualité

```bash
# Tests de non-régression
php bin/phpunit

# Audit de sécurité des dépendances
composer audit

# Cohérence entre les entités et la base
symfony console doctrine:schema:validate

# Suivi des logs en temps réel
symfony server:log
```

---

## 9. Modèle de journal RCA (Root Cause Analysis)

| Rubrique | Contenu attendu |
|---|---|
| Symptôme | Ce que l'utilisateur constate |
| Étapes pour reproduire | Scénario exact, pas à pas |
| Résultat attendu | Comportement conforme au cahier des charges |
| Résultat obtenu | Comportement constaté (code HTTP, message d'erreur) |
| Diagnostic | Outil utilisé et constat (Profiler, logs, stack trace) |
| Cause racine | Fichier, méthode et raison profonde |
| Correctif | Modification apportée |
| Test de non-régression | Nom du test PHPUnit qui verrouille le correctif |

---

## 10. Historique des livraisons

| Version | Date | Contenu |
|---|---|---|
| v1.0.1 | 06/12/2026 | Module legacy corrigé (badge `[STANDARD]`, moyenne sans `null`, tarifs 65 ans et cumul abonné), dépendances vulnérables mises à jour (28 alertes sur 11 paquets), suppressions en POST + CSRF, contrôle anti-IDOR, élimination des requêtes N+1, suite PHPUnit de non-régression |
| v1.1.0 | 06/12/2026 | Watchlist personnelle « À voir / Déjà vu » avec bascule asynchrone, avis des membres, refonte visuelle des formulaires |
| v2.0.0 | *Planifiée* | Billetterie en ligne (paiement Stripe), billets QR Code par e-mail, abonnement VIP |