# 🛠️ COMMANDES UTILES - Projet Symphony

## 🚀 DÉMARRAGE

```bash
# Démarrer le serveur PHP
php -S localhost:8000 -t public

# Ou avec Symfony CLI
symfony serve

# Démarrer MySQL (Windows)
net start MySQL80

# Vérifier les services
php bin/console about
```

---

## 💾 BASE DE DONNÉES

### Gestion de la base
```bash
# Créer la base de données
php bin/console doctrine:database:create

# Supprimer la base de données
php bin/console doctrine:database:drop --force

# Voir les migrations disponibles
php bin/console doctrine:migrations:list

# Exécuter les migrations
php bin/console doctrine:migrations:migrate

# Migrer vers une version spécifique
php bin/console doctrine:migrations:migrate Version20260611000001

# Annuler la dernière migration
php bin/console doctrine:migrations:migrate prev

# Vérifier le schéma
php bin/console doctrine:schema:validate

# Voir les différences de schéma
php bin/console doctrine:schema:update --dump-sql

# Forcer la mise à jour du schéma (⚠️ Attention en production)
php bin/console doctrine:schema:update --force
```

### Requêtes SQL directes
```bash
# Exécuter une requête
php bin/console dbal:run-sql "SELECT * FROM product LIMIT 5"

# Compter les produits
php bin/console dbal:run-sql "SELECT COUNT(*) as total FROM product"

# Lister les tables
php bin/console dbal:run-sql "SHOW TABLES"

# Voir la structure d'une table
php bin/console dbal:run-sql "DESCRIBE product"
```

---

## 🏗️ GÉNÉRATION DE CODE

### Entités
```bash
# Créer une nouvelle entité
php bin/console make:entity Product

# Ajouter un champ à une entité existante
php bin/console make:entity Product

# Générer les getters/setters manquants
php bin/console make:entity --regenerate

# Créer une migration après modification d'entité
php bin/console make:migration
```

### Contrôleurs
```bash
# Créer un contrôleur
php bin/console make:controller ProductController

# Créer un CRUD complet
php bin/console make:crud Product
```

### Formulaires
```bash
# Créer un type de formulaire
php bin/console make:form ProductType

# Créer un formulaire lié à une entité
php bin/console make:form ProductType Product
```

### Services
```bash
# Créer un service
php bin/console make:service ProductService
```

### Autres
```bash
# Créer un repository custom
php bin/console make:repository Product

# Créer un validator
php bin/console make:validator

# Créer un event subscriber
php bin/console make:subscriber

# Créer un listener
php bin/console make:listener

# Créer un command
php bin/console make:command app:import-products

# Créer des fixtures
php bin/console make:fixtures ProductFixtures
```

---

## 🔍 DEBUGGING & INFORMATIONS

### Routes
```bash
# Lister toutes les routes
php bin/console debug:router

# Rechercher une route
php bin/console debug:router product

# Voir les détails d'une route
php bin/console debug:router product_index

# Matcher une URL
php bin/console router:match /products/5
```

### Services
```bash
# Lister tous les services
php bin/console debug:container

# Rechercher un service
php bin/console debug:container product

# Voir les détails d'un service
php bin/console debug:container App\Service\ProductService

# Voir l'autowiring
php bin/console debug:autowiring

# Voir un service spécifique autowirable
php bin/console debug:autowiring ProductService
```

### Configuration
```bash
# Voir toute la config
php bin/console debug:config

# Config d'un bundle
php bin/console debug:config framework

# Config Doctrine
php bin/console debug:config doctrine

# Variables d'environnement
php bin/console debug:container --env-vars

# Voir les paramètres
php bin/console debug:container --parameters
```

### Events
```bash
# Lister les événements
php bin/console debug:event-dispatcher

# Événements d'un dispatcher spécifique
php bin/console debug:event-dispatcher kernel.request
```

### Twig
```bash
# Lister les fonctions Twig
php bin/console debug:twig

# Lint des templates
php bin/console lint:twig templates/
```

---

## 🧪 TESTS

```bash
# Installer PHPUnit
composer require --dev symfony/test-pack

# Lancer tous les tests
php bin/phpunit

# Lancer un fichier de test
php bin/phpunit tests/Service/ProductServiceTest.php

# Avec coverage
php bin/phpunit --coverage-html var/coverage

# Tests fonctionnels seulement
php bin/phpunit tests/Controller/

# Créer un test
php bin/console make:test
```

---

## 🗑️ CACHE

```bash
# Vider le cache
php bin/console cache:clear

# Vider le cache prod
php bin/console cache:clear --env=prod

# Vider le cache et warmup
php bin/console cache:warmup

# Voir les pools de cache
php bin/console cache:pool:list

# Vider un pool spécifique
php bin/console cache:pool:clear cache.app

# Voir les stats d'un pool
php bin/console cache:pool:prune
```

---

## 📦 ASSETS

```bash
# Installer les assets dans public/
php bin/console assets:install

# Avec liens symboliques
php bin/console assets:install --symlink

# Compiler avec Webpack Encore
npm run dev

# Compiler pour production
npm run build

# Watcher
npm run watch

# Dev server Webpack
npm run dev-server
```

---

## 📊 DONNÉES DE TEST

### Fixtures
```bash
# Charger les fixtures
php bin/console doctrine:fixtures:load

# Charger sans confirmation
php bin/console doctrine:fixtures:load --no-interaction

# Ajouter aux données existantes
php bin/console doctrine:fixtures:load --append
```

### Scripts personnalisés
```bash
# Créer un utilisateur
php scripts/create_user.php admin@example.com password123

# Créer des produits de démo
php scripts/seed_products.php

# Initialiser Phase 2
php scripts/init_phase2.php
```

---

## 🔐 SÉCURITÉ

```bash
# Vérifier les vulnérabilités
composer audit

# Ou avec Symfony CLI
symfony security:check

# Encoder un mot de passe
php bin/console security:hash-password

# Voir les voters
php bin/console debug:firewall

# Voir les utilisateurs en mémoire
php bin/console security:dump-users
```

---

## 📧 EMAIL (si Mailer installé)

```bash
# Configurer le mailer
php bin/console mailer:test recipient@example.com

# Voir les emails dans le profiler en dev
# http://localhost:8000/_profiler
```

---

## 🚀 PRODUCTION

### Préparation
```bash
# Installer les dépendances prod uniquement
composer install --no-dev --optimize-autoloader

# Vider et warmup le cache prod
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup

# Compiler les assets pour prod
npm run build

# Migrations en prod
php bin/console doctrine:migrations:migrate --no-interaction --env=prod

# Dump des variables d'env pour Composer
composer dump-env prod
```

### Optimisations
```bash
# Optimiser l'autoloader
composer dump-autoload --optimize --classmap-authoritative

# Preload OPcache (PHP 7.4+)
# Dans php.ini:
# opcache.preload=/path/to/var/cache/prod/App_KernelProdContainer.preload.php
```

---

## 📈 PERFORMANCE

```bash
# Profiler une commande
php -dxdebug.mode=profile bin/console your:command

# Avec Blackfire (si installé)
blackfire run php bin/console your:command

# Analyser les requêtes SQL
php bin/console doctrine:query:sql "SELECT * FROM product"

# Voir les requêtes lentes dans les logs
tail -f var/log/dev.log | grep doctrine
```

---

## 🔧 MAINTENANCE

```bash
# Voir les versions
php --version
composer --version
symfony version  # Si Symfony CLI installé

# Mettre à jour les dépendances
composer update

# Mettre à jour une dépendance spécifique
composer update symfony/form

# Vérifier les dépendances obsolètes
composer outdated

# Nettoyer le projet
rm -rf var/cache/* var/log/*
composer install
php bin/console cache:clear
```

---

## 🐳 DOCKER (si utilisé)

```bash
# Construire les images
docker-compose build

# Démarrer les services
docker-compose up -d

# Voir les logs
docker-compose logs -f

# Exécuter une commande dans un container
docker-compose exec php php bin/console cache:clear

# Arrêter les services
docker-compose down

# Tout supprimer (containers, volumes, images)
docker-compose down -v --rmi all
```

---

## 📝 GIT

```bash
# Statut
git status

# Ajouter tous les fichiers
git add .

# Commit
git commit -m "feat: ajout des catégories"

# Push
git push origin main

# Nouvelle branche
git checkout -b feature/stock-management

# Voir l'historique
git log --oneline --graph
```

---

## 🎨 QUALITÉ DU CODE

```bash
# PHP-CS-Fixer (si installé)
vendor/bin/php-cs-fixer fix src/

# PHPStan (si installé)
vendor/bin/phpstan analyse src/

# Rector (si installé)
vendor/bin/rector process src/
```

---

## 📚 DOCUMENTATION

```bash
# Générer la doc API (si API Platform)
php bin/console api:openapi:export

# Voir toutes les commandes disponibles
php bin/console list

# Aide sur une commande spécifique
php bin/console help make:entity
```

---

## 🆘 AIDE RAPIDE

```bash
# Version de Symfony
php bin/console about

# Tout sur l'environnement
php bin/console debug:container --env-vars

# Services liés à "product"
php bin/console debug:container product

# Routes contenant "product"
php bin/console debug:router | grep product

# Événements disponibles
php bin/console debug:event-dispatcher

# Configuration complète
php bin/console config:dump framework
```

---

## 💡 ASTUCES

### Alias utiles (à ajouter dans .bashrc ou .zshrc)
```bash
alias sf='php bin/console'
alias sfc='php bin/console cache:clear'
alias sfr='php bin/console debug:router'
alias sfm='php bin/console make:migration && php bin/console doctrine:migrations:migrate'
```

### Avec ces alias:
```bash
sf cache:clear      # au lieu de php bin/console cache:clear
sfc                 # vider le cache
sfr                 # voir les routes
sfm                 # créer et exécuter migration
```

---

**Gardez ce fichier sous la main pour un accès rapide aux commandes ! 📌**