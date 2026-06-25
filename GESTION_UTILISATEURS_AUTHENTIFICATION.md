# 🔐 Gestion des Utilisateurs & Authentification

**Date:** 2026-06-19  
**Statut:** ✅ **PARTIELLEMENT IMPLÉMENTÉ**

---

## 📋 Synthèse Générale

L'authentification est **bien configurée** avec Symfony Security. Il existe :
- ✅ Système d'authentification complet
- ✅ Hiérarchie de rôles
- ✅ Réinitialisation de mot de passe par email
- ✅ API JWT pour applications externes
- ❌ Interface admin de gestion des utilisateurs (À CRÉER)

---

## 🔑 Authentification & Sécurité

### 1. Entité User (`src/Entity/User.php`)

**Implémente:**
- `UserInterface` - Contrat Symfony Security
- `PasswordAuthenticatedUserInterface` - Gestion des mots de passe

**Propriétés:**
```php
- id: int (auto-incrément)
- email: string (identifiant unique) ← Utilisé pour login
- roles: array (rôles de l'utilisateur)
- password: string (hash bcrypt/argon2)
- resetToken: string|null (jeton réinitialisation mot de passe)
- resetTokenExpiresAt: DateTimeImmutable|null (expiration token)
```

**Rôles Garantis:**
- Tous les utilisateurs ont au minimum `ROLE_USER`
- Gestion des rôles via `getRoles()` / `setRoles(array)`

**Sécurité Session:**
- Le mot de passe en session est remplacé par son CRC32C (sécurité + performance)

---

## 🛡️ Configuration de Sécurité (`config/packages/security.yaml`)

### Hiérarchie de Rôles

```yaml
ROLE_ADMIN
  ├── ROLE_MANAGER
  │    ├── ROLE_SUPPORT
  │    └── ROLE_USER
  └── ROLE_MANAGER
       ├── ROLE_SUPPORT
       └── ROLE_USER
```

**Structure:**
```
ROLE_ADMIN     : Accès complet à l'application
ROLE_MANAGER   : Gestion des stocks, produits, utilisateurs
ROLE_SUPPORT   : Support client, gestion des tickets
ROLE_USER      : Utilisateur standard (lecture seule)
```

### Pare-feu (Firewalls)

#### 1. **Dev Firewall**
```yaml
pattern: ^/(_profiler|_wdt|assets|build)/
security: false
```
- Outils Symfony Profiler toujours accessibles

#### 2. **API Firewall**
```yaml
pattern: ^/api
stateless: true
authenticators: JwtAuthenticator
```
- Authentification JWT (sans session)
- Endpoint public: `/api/authenticate`

#### 3. **Main Firewall**
```yaml
lazy: true
provider: app_user_provider
form_login:
  login_path: app_login
  check_path: app_login
  username_parameter: email
  password_parameter: password
```
- Authentification par formulaire web
- Paramètre d'identifiant: `email` (pas `username`)
- CSRF token obligatoire

### Contrôle d'Accès

```yaml
access_control:
  - { path: ^/login$, roles: PUBLIC_ACCESS }
  - { path: ^/logout$, roles: PUBLIC_ACCESS }
  - { path: ^/api/authenticate$, roles: PUBLIC_ACCESS }
  - { path: ^/api, roles: IS_AUTHENTICATED_FULLY }
  - { path: ^/products, roles: ROLE_USER }
  - { path: ^/tickets, roles: ROLE_USER }
```

**Logique:**
- Login/Logout: Publics (non authentifiés)
- API `/api/authenticate`: Public (pour obtenir JWT)
- Autres API: Authentification requise
- `/products`, `/tickets`: `ROLE_USER` minimum

---

## 🛣️ Routes d'Authentification

### Routes Web (Form-based)

| Route | Méthode | Contrôleur | Description |
|-------|---------|-----------|-------------|
| `/` | GET | SecurityController::home() | Redirection selon statut auth |
| `/login` | GET/POST | SecurityController::login() | Formulaire de connexion |
| `/logout` | GET | SecurityController::logout() | Déconnexion (interceptée par pare-feu) |
| `/forgot-password` | GET/POST | PasswordResetController::forgotPassword() | Demande réinitialisation |
| `/reset-password/{token}` | GET/POST | PasswordResetController::resetPassword() | Réinitialisation mot de passe |

### Routes API (JWT)

| Route | Méthode | Contrôleur | Description |
|-------|---------|-----------|-------------|
| `/api/authenticate` | POST | AuthApiController::authenticate() | Obtenir JWT token |

**Payload `/api/authenticate`:**
```json
{
  "email": "user@example.com",
  "password": "plaintext_password"
}
```

**Réponse:**
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "roles": ["ROLE_USER", "ROLE_SUPPORT"]
}
```

---

## 📄 Formulaires

### ForgotPasswordType (`src/Form/ForgotPasswordType.php`)
- Champ: Email
- Action: Envoie lien réinitialisation

### ResetPasswordType (`src/Form/ResetPasswordType.php`)
- Champs: Nouveau mot de passe, confirmation
- Action: Hash et sauvegarde du nouveau password

### [Ajouter ici si LoginType exists]

---

## 📧 Emails

### Password Reset Email (`templates/emails/password_reset.html.twig`)
- Lien réinitialisation valide 1 heure
- Template professionnelle

---

## ❌ Problème Identifié: Pas d'Interface Admin

### Éléments Manquants

1. **Pas de UserController**
   - Aucune page pour lister les utilisateurs
   - Aucune page pour créer/modifier/supprimer utilisateurs
   - Aucune interface d'assignation de rôles

2. **Pas de Templates de Gestion**
   - Pas de `templates/user/index.html.twig` (liste)
   - Pas de `templates/user/new.html.twig` (création)
   - Pas de `templates/user/edit.html.twig` (modification)

3. **Pas de Route Admin**
   - Pas de `/users` dans la sidebar
   - Pas de gestion complète des rôles

---

## 🎯 Recommandations

### Option 1: Créer Interface Admin Complète (Recommandée)

**À créer:**
1. `src/Controller/UserController.php` - Gestion CRUD
2. `templates/user/index.html.twig` - Liste des utilisateurs
3. `templates/user/new.html.twig` - Création utilisateur
4. `templates/user/edit.html.twig` - Édition utilisateur
5. Ajouter menu "Utilisateurs" dans sidebar (admin only)

**Fonctionnalités:**
- ✅ Lister tous les utilisateurs
- ✅ Créer un nouvel utilisateur
- ✅ Modifier profil utilisateur
- ✅ Assigner rôles (ROLE_USER, ROLE_SUPPORT, ROLE_MANAGER, ROLE_ADMIN)
- ✅ Activer/Désactiver utilisateur
- ✅ Supprimer utilisateur
- ✅ Réinitialiser mot de passe
- ✅ Audit des actions (AuditLog)

### Option 2: Créer via Symfony Maker Bundle (Quickstart)

```bash
php bin/console make:crud User
```

Génère automatiquement:
- UserController avec CRUD complet
- Templates bootstrap
- Formulaire

---

## 🔍 Routes Manquantes

```yaml
user_index:
  path: /users
  controller: App\Controller\UserController::index
  methods: [GET]
  requirements:
    roles: ROLE_ADMIN

user_new:
  path: /users/new
  controller: App\Controller\UserController::new
  methods: [GET, POST]
  requirements:
    roles: ROLE_ADMIN

user_edit:
  path: /users/{id}/edit
  controller: App\Controller\UserController::edit
  methods: [GET, POST]
  requirements:
    id: \d+
    roles: ROLE_ADMIN

user_delete:
  path: /users/{id}/delete
  controller: App\Controller\UserController::delete
  methods: [POST]
  requirements:
    id: \d+
    roles: ROLE_ADMIN

user_show:
  path: /users/{id}
  controller: App\Controller\UserController::show
  methods: [GET]
  requirements:
    id: \d+
```

---

## 📊 Statut Actuel

### ✅ Implémenté

- [x] Entité User avec Symfony Security
- [x] Hiérarchie de rôles (4 niveaux)
- [x] Authentification par formulaire
- [x] API JWT
- [x] Réinitialisation mot de passe par email
- [x] Gestion de session sécurisée
- [x] Contrôle d'accès par rôle
- [x] Provider utilisateur (base données)

### ❌ Non Implémenté

- [ ] Interface admin de gestion des utilisateurs
- [ ] Page de liste des utilisateurs
- [ ] Formulaire de création d'utilisateur
- [ ] Formulaire d'édition d'utilisateur
- [ ] Page de suppression d'utilisateur
- [ ] Assignation dynamique de rôles via UI
- [ ] Activation/Désactivation utilisateur
- [ ] Dashboard admin avec stats utilisateurs

---

## 🚀 Prochaines Étapes

### Phase 1: Création Interface Admin (Priorité Haute)

1. Créer `UserController` avec routes CRUD
2. Générer formulaires avec `make:form`
3. Créer templates Twig (index, new, edit, show)
4. Ajouter lien sidebar "Gestion des utilisateurs"
5. Implémenter logique suppression en cascade

### Phase 2: Améliorations (Priorité Moyenne)

1. Ajout champ `active: boolean` pour désactiver comptes
2. Historique connexions (last_login_at)
3. Protection contre suppression de compte admin
4. 2FA (authentification double facteur)
5. Import/Export CSV d'utilisateurs

### Phase 3: Sécurité Avancée (Priorité Basse)

1. Audit logging pour toutes modifications utilisateurs
2. Alertes email pour création/suppression comptes
3. Rate limiting sur authentification
4. Session timeout configurable

---

## 📝 Fichiers Clés

| Fichier | Type | Statut |
|---------|------|--------|
| `src/Entity/User.php` | Entity | ✅ Complet |
| `src/Repository/UserRepository.php` | Repository | ✅ Complet |
| `config/packages/security.yaml` | Config | ✅ Complet |
| `src/Controller/SecurityController.php` | Controller | ✅ Complet |
| `src/Controller/PasswordResetController.php` | Controller | ✅ Complet |
| `src/Controller/Api/AuthApiController.php` | API Controller | ✅ Complet |
| `src/Controller/UserController.php` | Controller | ❌ À CRÉER |
| `templates/user/*.html.twig` | Templates | ❌ À CRÉER |
| `src/Form/UserType.php` | Form | ⚠️ À VÉRIFIER |

---

## 🔐 Notes de Sécurité

1. **Mots de passe**: Hashe avec bcrypt/argon2 (sécurisé) ✅
2. **CSRF Protection**: Activée sur login ✅
3. **SQL Injection**: Doctrine ORM prévient ✅
4. **Session**: CRC32C du password = sécurisé ✅
5. **JWT**: Pour API stateless ✅
6. **Rôles**: Vérifiés côté serveur ✅

---

**Status:** ⚠️ **Authentification fonctionnelle, gestion admin manquante**  
**Action Recommandée:** Créer interface UserController + Templates
