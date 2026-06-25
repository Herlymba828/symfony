# 🚀 Guide de Mise en Production - Symphony Project

Ce guide détaille les étapes nécessaires pour déployer le projet Symphony en production avec toutes les nouvelles fonctionnalités PHP.

---

## 📋 Prérequis

### Extensions PHP
- PHP >= 8.2
- Extensions requises:
  - `gd` - Pour le redimensionnement d'images
  - `fileinfo` - Pour la validation des types de fichiers
  - `pdo_mysql` - Pour la base de données
  - `mbstring` - Pour la manipulation de chaînes
  - `json` - Pour l'API JSON
  - `ctype` - Pour la validation
  - `iconv` - Pour la conversion d'encodage

### Base de Données
- MySQL 5.7+ ou MariaDB 10.3+
- Accès administrateur pour créer la base de données

### Serveur Web
- Apache 2.4+ ou Nginx 1.18+
- Configuration HTTPS recommandée

### Système de Cache (Optionnel)
- Redis 5.0+ (recommandé pour la production)
- Ou APCu (alternative)

---

## 🔧 Étape 1: Configuration de l'Environnement

### 1.1 Variables d'Environnement

Créer ou modifier le fichier `.env`:

```bash
# .env
APP_ENV=prod
APP_SECRET=<générer une clé secrète unique>
DATABASE_URL="mysql://user:password@127.0.0.1:3306/symphony_db?serverVersion=8.0&charset=utf8mb4"
```

Générer une clé secrète:
```bash
php bin/console secrets:set APP_SECRET
```

### 1.2 Configuration du Cache

Pour la production, utiliser Redis:

Modifier `config/packages/cache.yaml`:
```yaml
framework:
    cache:
        prefix_seed: symphony_project
        app: cache.adapter.redis
        default_redis_provider: redis://localhost:6379
        pools:
            product_search_cache:
                adapter: cache.adapter.redis
                default_lifetime: 3600
```

### 1.3 Configuration du Rate Limiting

Activer le rate limiting dans `config/services.yaml`:
```yaml
services:
    # Configuration des rate limiters
    App\Security\RateLimiterListener:
        arguments:
            $apiLimiter: '@api_limiter.limiter'
            $loginLimiter: '@login_limiter.limiter'
```

Activer l'event listener dans `src/Security/RateLimiterListener.php`:
```php
#[AsEventListener(priority: 10)]
public function onKernelRequest(RequestEvent $event): void
```

---

## 🗄️ Étape 2: Configuration de la Base de Données

### 2.1 Créer la Base de Données

```bash
mysql -u root -p
CREATE DATABASE symphony_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'symfony_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON symphony_db.* TO 'symfony_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2.2 Exécuter les Migrations

```bash
php bin/console doctrine:migration:migrate --no-interaction
```

### 2.3 Vérifier la Structure

```bash
php bin/console doctrine:schema:validate
```

---

## 📁 Étape 3: Préparation des Répertoires

### 3.1 Créer les Répertoires Nécessaires

```bash
mkdir -p public/uploads/products
mkdir -p var/log
mkdir -p var/cache
```

### 3.2 Définir les Permissions

```bash
# Pour Linux/macOS
chmod -R 755 public/uploads/products
chmod -R 755 var/log
chmod -R 755 var/cache

# Pour le cache en production
chmod -R 777 var/cache
```

### 3.3 Créer le fichier .gitignore pour uploads

Ajouter à `.gitignore`:
```
/public/uploads/*
!/public/uploads/.gitkeep
```

Créer le fichier `.gitkeep`:
```bash
touch public/uploads/products/.gitkeep
```

---

## 🏗️ Étape 4: Build des Assets

### 4.1 Installer les Dépendances Node

```bash
npm install
```

### 4.2 Compiler les Assets

```bash
npm run build
```

### 4.3 Vérifier les Assets

Les fichiers compilés doivent être dans `public/build/`.

---

## 🔒 Étape 5: Configuration de la Sécurité

### 5.1 Configuration HTTPS

Configurer le serveur web pour HTTPS:

**Apache (.htaccess):**
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

**Nginx:**
```nginx
server {
    listen 80;
    server_name example.com;
    return 301 https://$server_name$request_uri;
}
```

### 5.2 Headers de Sécurité

Ajouter dans `config/packages/security.yaml`:
```yaml
security:
    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: login
                check_path: login
                enable_csrf: true
            logout:
                path: logout
                target: dashboard
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/api, roles: ROLE_USER }
        - { path: ^/, roles: ROLE_USER }
```

### 5.3 CSP Headers (Content Security Policy)

Ajouter dans `config/packages/security.yaml`:
```yaml
security:
    csp:
        enabled: true
        policies:
            script-src:
                - 'self'
                - 'unsafe-inline'
                - 'unsafe-eval'
            style-src:
                - 'self'
                - 'unsafe-inline'
            img-src:
                - 'self'
                - 'data:'
```

---

## 🚀 Étape 6: Déploiement

### 6.1 Vider le Cache de Production

```bash
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod
```

### 6.2 Optimiser le Composer Autoloader

```bash
composer dump-autoload --optimize --no-dev
```

### 6.3 Vérifier la Configuration

```bash
php bin/console debug:config --env=prod
php bin/console debug:router --env=prod
```

---

## 🧪 Étape 7: Tests de Validation

### 7.1 Tester l'Application

```bash
# Tester les routes
php bin/console router:match /dashboard

# Tester la connexion BDD
php bin/console doctrine:database:connect --env=prod

# Tester le cache
php bin/console cache:pool:clear product_search_cache --env=prod
```

### 7.2 Tester l'API

```bash
# Tester l'endpoint de liste
curl -X GET http://localhost/api/products

# Tester l'endpoint de création
curl -X POST http://localhost/api/products \
  -H "Content-Type: application/json" \
  -d '{"name":"Test","description":"Test","price":"99.99","quantity":10}'
```

### 7.3 Tester l'Upload d'Images

```bash
# Tester l'upload
curl -X POST http://localhost/api/products/1/image \
  -F "image=@/path/to/image.jpg"
```

---

## 📊 Étape 8: Monitoring

### 8.1 Configurer les Logs

Modifier `config/packages/monolog.yaml`:
```yaml
monolog:
    handlers:
        main:
            type: stream
            path: "%kernel.logs_dir%/prod.log"
            level: info
            channels: ["!event"]
```

### 8.2 Activer le Profiler (en production avec restriction)

Modifier `config/packages/dev/web_profiler.yaml`:
```yaml
web_profiler:
    toolbar: false
    intercept_redirects: false
    excluded_providers:
        - doctrine
```

### 8.3 Configurer les Alertes

Ajouter une surveillance pour:
- Espace disque (répertoire uploads)
- Connexion Redis
- Erreurs PHP dans les logs

---

## 🔧 Étape 9: Maintenance

### 9.1 Nettoyage Régulier

```bash
# Nettoyer le cache ancien
php bin/console cache:pool:clear cache.app --env=prod

# Nettoyer les logs anciens (> 30 jours)
find var/log -name "*.log" -mtime +30 -delete
```

### 9.2 Sauvegardes

**Base de données:**
```bash
mysqldump -u symfony_user -p symphony_db > backup_$(date +%Y%m%d).sql
```

**Fichiers:**
```bash
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/uploads/
```

### 9.3 Mises à jour

```bash
# Mettre à jour les dépendances
composer update --no-dev

# Exécuter les migrations
php bin/console doctrine:migration:migrate --no-interaction

# Vider le cache
php bin/console cache:clear --env=prod
```

---

## 🌐 Étape 10: Configuration du Serveur Web

### Apache

```apache
<VirtualHost *:80>
    ServerName example.com
    DocumentRoot /var/www/symphony_project/public
    
    <Directory /var/www/symphony_project/public>
        AllowOverride All
        Require all granted
        
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^(.*)$ index.php [QSA,L]
        </IfModule>
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/symphony_error.log
    CustomLog ${APACHE_LOG_DIR}/symphony_access.log combined
</VirtualHost>
```

### Nginx

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/symphony_project/public;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## ✅ Checklist de Déploiement

- [ ] Variables d'environnement configurées
- [ ] Base de données créée et migrations exécutées
- [ ] Répertoires créés avec permissions correctes
- [ ] Assets compilés
- [ ] Cache configuré (Redis recommandé)
- [ ] Rate limiting activé
- [ ] HTTPS configuré
- [ ] Headers de sécurité configurés
- [ ] Cache de production vidé
- [ ] Autoloader optimisé
- [ ] Logs configurés
- [ ] Sauvegardes automatisées
- [ ] Monitoring configuré
- [ ] Tests de validation passés
- [ ] Documentation mise à jour

---

## 🚨 Dépannage

### Erreur: "GD extension not loaded"
```bash
# Ubuntu/Debian
sudo apt-get install php-gd

# CentOS/RHEL
sudo yum install php-gd

# Redémarrer PHP-FPM
sudo systemctl restart php-fpm
```

### Erreur: "Redis connection refused"
```bash
# Vérifier que Redis tourne
sudo systemctl status redis

# Démarrer Redis
sudo systemctl start redis

# Activer Redis au démarrage
sudo systemctl enable redis
```

### Erreur: "Permission denied" pour uploads
```bash
# Corriger les permissions
chmod -R 755 public/uploads/products
chown -R www-data:www-data public/uploads/products
```

### Erreur: "Cache directory not writable"
```bash
chmod -R 777 var/cache
```

---

## 📞 Support

En cas de problème:
1. Vérifier les logs dans `var/log/prod.log`
2. Vérifier la configuration avec `php bin/console debug:config`
3. Tester la connexion BDD avec `php bin/console doctrine:database:connect`
4. Consulter la documentation Symfony: https://symfony.com/doc/current/deployment.html

---

**Dernière mise à jour:** 11 juin 2026
