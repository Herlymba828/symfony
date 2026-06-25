# Symphony - Gestion de Produits

Application professionnelle de gestion de produits et de stock développée avec Symfony 7.4.

## 📋 Description

Symphony est une application web moderne permettant de gérer efficacement un catalogue de produits, les catégories, les mouvements de stock et les logs d'audit. Elle offre une interface utilisateur épurée et professionnelle avec des fonctionnalités avancées de gestion d'inventaire.

## ✨ Fonctionnalités

- **Gestion des produits** : Création, modification, suppression et consultation de produits
- **Gestion des catégories** : Organisation des produits par catégories
- **Gestion du stock** : Suivi des mouvements de stock (entrées/sorties)
- **Audit logs** : Traçabilité complète des actions effectuées
- **Upload d'images** : Gestion des images produits avec VichUploaderBundle
- **Statistiques** : Dashboard avec indicateurs clés de performance
- **Filtres avancés** : Recherche et filtrage des produits
- **Interface moderne** : Design épuré et professionnel avec Bootstrap 5
- **Sécurité** : Authentification et autorisation des utilisateurs

## 🛠️ Stack Technique

### Backend
- **PHP** >= 8.2
- **Symfony** 7.4
- **Doctrine ORM** 3.6
- **Doctrine Migrations** 3.7
- **VichUploaderBundle** 2.9

### Frontend
- **Bootstrap** 5.3
- **Bootstrap Icons** 1.11
- **Webpack Encore** 2.4
- **Google Fonts** (Inter)

### Base de données
- **MySQL** ou **PostgreSQL** (configurable)

## 📦 Prérequis

- PHP >= 8.2
- Composer
- Node.js & npm
- MySQL ou PostgreSQL
- Git

## 🚀 Installation

### 1. Cloner le repository

```bash
git clone <repository-url>
cd Symphony_project
```

### 2. Installer les dépendances PHP

```bash
composer install
```

### 3. Installer les dépendances JavaScript

```bash
npm install
```

### 4. Configurer l'environnement

Copier le fichier `.env` et configurer les variables d'environnement :

```bash
cp .env .env.local
```

Modifier les variables suivantes dans `.env.local` :

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/symphony_db?serverVersion=8.0"
APP_ENV=dev
APP_SECRET=your-secret-key
```

### 5. Créer la base de données

```bash
php bin/console doctrine:database:create
```

### 6. Exécuter les migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 7. Créer un utilisateur administrateur

```bash
php scripts/create_user.php
```

Ou utiliser le script Symfony :

```bash
php scripts/create_user_symfony.php
```

### 8. Compiler les assets

```bash
npm run build
```

En développement :

```bash
npm run dev
```

### 9. Démarrer le serveur

```bash
php bin/console server:run
```

Ou utiliser Docker :

```bash
docker-compose up -d
```

## 📖 Utilisation

### Accéder à l'application

Ouvrir votre navigateur et accéder à : `http://localhost:8000`

### Connexion

Utilisez les identifiants créés lors de l'étape 7 (par défaut : email et mot de passe configurés dans le script).

### Navigation

- **Dashboard** : Vue d'ensemble des statistiques
- **Produits** : Gestion du catalogue de produits
- **Catégories** : Gestion des catégories de produits
- **Stock** : Suivi des mouvements de stock
- **Audit Logs** : Historique des actions

## 📁 Structure du projet

```
Symphony_project/
├── assets/              # Assets JavaScript et CSS
├── bin/                 # Scripts Symfony
├── config/              # Configuration de l'application
│   ├── packages/       # Configuration des bundles
│   └── routes/         # Configuration des routes
├── migrations/          # Migrations Doctrine
├── public/             # Fichiers publics
│   ├── css/            # Stylesheets
│   └── uploads/        # Fichiers uploadés
├── scripts/            # Scripts utilitaires
├── src/                # Code source
│   ├── Controller/     # Contrôleurs
│   ├── Entity/         # Entités Doctrine
│   ├── Event/          # Événements
│   ├── EventListener/  # Écouteurs d'événements
│   ├── Form/           # Formulaires
│   ├── Repository/     # Repositories Doctrine
│   └── Service/        # Services métier
├── templates/          # Templates Twig
├── vendor/             # Dépendances Composer
└── var/                # Fichiers temporaires
```

## 🔧 Configuration

### Base de données

La configuration de la base de données se fait dans le fichier `.env.local` :

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/symphony_db?serverVersion=8.0"
```

Pour PostgreSQL :

```env
DATABASE_URL="postgresql://user:password@127.0.0.1:5432/symphony_db?serverVersion=16"
```

### Upload de fichiers

La configuration des uploads se trouve dans `config/packages/vich_uploader.yaml` :

```yaml
vich_uploader:
    db_driver: orm
    mappings:
        products:
            uri_prefix: /uploads/products
            upload_destination: '%kernel.project_dir%/public/uploads/products'
            namer: Vich\UploaderBundle\Naming\SmartUniqueNamer
```

## 🧪 Développement

### Compiler les assets en mode watch

```bash
npm run watch
```

### Vider le cache

```bash
php bin/console cache:clear
```

### Créer une nouvelle migration

```bash
php bin/console doctrine:migrations:generate
```

### Créer un contrôleur

```bash
php bin/console make:controller
```

### Créer une entité

```bash
php bin/console make:entity
```

### Créer un formulaire

```bash
php bin/console make:form
```

## 📚 Documentation API

La documentation de l'API est disponible dans le fichier `DOCUMENTATION_API.md`.

### Endpoints principaux

- `GET /products` - Liste des produits
- `POST /products` - Créer un produit
- `PUT /products/{id}` - Modifier un produit
- `DELETE /products/{id}` - Supprimer un produit
- `GET /categories` - Liste des catégories
- `GET /audit-logs` - Liste des logs d'audit

## 🚢 Déploiement

### Préparation

1. Mettre `APP_ENV=prod` dans `.env.local`
2. Compiler les assets pour la production :

```bash
npm run build
```

3. Vider le cache de production :

```bash
php bin/console cache:clear --env=prod
```

### Docker

Utiliser `docker-compose.yaml` pour le déploiement en conteneur :

```bash
docker-compose up -d
```

### Mise en production

Voir le guide détaillé dans `GUIDE_MISE_EN_PRODUCTION.md`.

## 🤝 Contribution

1. Fork le projet
2. Créer une branche (`git checkout -b feature/ma-fonctionnalite`)
3. Commit les changements (`git commit -am 'Ajout de ma fonctionnalité'`)
4. Push vers la branche (`git push origin feature/ma-fonctionnalite`)
5. Créer une Pull Request

## 📄 Licence

Proprietary

## 👥 Auteurs

- **MAMBOUNDOU Herly** - Développeur principal

## 📞 Support

Pour toute question ou problème, veuillez ouvrir une issue dans le repository.

## 🗺️ Roadmap

- [ ] Ajout de la gestion des fournisseurs
- [ ] Rapports PDF avancés
- [ ] Intégration avec des API externes
- [ ] Mode sombre complet
- [ ] Notifications en temps réel
- [ ] API REST complète
- [ ] Tests automatisés

## 📝 Notes

- L'application utilise Symfony 7.4 avec PHP 8.2+
- Le design utilise Bootstrap 5 avec une palette de couleurs professionnelle
- Les images sont stockées dans `public/uploads/products`
- Les logs d'audit sont automatiquement enregistrés pour chaque action CRUD
