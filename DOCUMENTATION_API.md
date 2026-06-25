# 📚 Documentation API - Symphony Project

## 🚀 Nouvelles Fonctionnalités PHP

Cette documentation décrit les nouvelles fonctionnalités PHP implémentées pour le projet Symphony.

---

## 🔍 Système de Recherche Avancée avec Cache

### Configuration
Le cache est configuré dans `config/packages/cache.yaml`:
```yaml
pools:
    product_search_cache:
        adapter: cache.adapter.filesystem
        default_lifetime: 3600
```

### Utilisation
Les résultats de recherche sont mis en cache pendant 1 heure pour améliorer les performances.

```php
// Dans ProductRepository
public function findBySearchCriteria(?string $query = null, array $filters = []): array
{
    $cacheKey = $this->generateCacheKey($query, $filters);
    
    return $this->productSearchCache->get($cacheKey, function (ItemInterface $item) use ($query, $filters) {
        $item->expiresAfter(3600);
        // ... logique de recherche
    });
}
```

---

## 🌐 API REST

### Endpoints Principaux

#### Liste des produits
```
GET /api/products?page=1&limit=20&search=term&min_price=10&max_price=100
```

#### Détails d'un produit
```
GET /api/products/{id}
```

#### Créer un produit
```
POST /api/products
Content-Type: application/json

{
    "name": "Nom du produit",
    "description": "Description",
    "price": 99.99,
    "quantity": 10
}
```

#### Mettre à jour un produit
```
PUT /api/products/{id}
Content-Type: application/json

{
    "name": "Nouveau nom",
    "price": 149.99
}
```

#### Supprimer un produit
```
DELETE /api/products/{id}
```

#### Recherche
```
GET /api/products/search?q=term&min_price=10&max_price=100
```

#### Statistiques
```
GET /api/products/statistics
```

#### Export CSV
```
GET /api/products/export?format=csv
```

#### Export JSON
```
GET /api/products/export?format=json
```

---

## 📷 Gestion des Images

### Upload d'image
```
POST /api/products/{id}/image
Content-Type: multipart/form-data

image: [fichier]
```

### Suppression d'image
```
DELETE /api/products/{id}/image
```

### Service ImageService
Le service gère:
- Validation des types (JPEG, PNG, WebP, GIF)
- Taille maximale: 5MB
- Redimensionnement automatique (max 800x600)
- Génération de noms uniques
- Suppression des anciennes images

---

## 📊 Export PDF

### Export des produits
```
GET /api/products/export/pdf?min_price=10&max_price=100
```

### Export des statistiques
```
GET /api/products/export/statistics
```

### Service PdfExportService
Génère des rapports HTML avec:
- Statistiques générales
- Liste des produits
- Alertes de stock
- Top produits par valeur
- Produits récents

---

## 🔐 Rate Limiting

### Configuration
Dans `config/packages/rate_limiter.yaml`:
```yaml
api_limiter:
    cache_pool: cache.app
    policy: token_bucket
    limit: 100
    rate: { interval: '1 minute' }

login_limiter:
    cache_pool: cache.app
    policy: sliding_window
    limit: 5
    rate: { interval: '15 minutes' }
```

### Limites
- **API**: 100 requêtes/minute
- **Login**: 5 tentatives/15 minutes

---

## 📋 Audit Trail

### Actions Loggées
- `create` - Création d'entité
- `update` - Mise à jour d'entité
- `delete` - Suppression d'entité
- `read` - Lecture d'entité
- `login` - Connexion utilisateur
- `logout` - Déconnexion utilisateur
- `export` - Export de données
- `stock_update` - Mise à jour de stock
- `stock_alert` - Alerte de stock

### Endpoints
```
GET /audit-logs
GET /audit-logs/{id}
GET /audit-logs/entity/{type}/{id}
GET /audit-logs/user/{id}
```

### Service AuditLogService
```php
// Logger une action
$auditLogService->log($action, $entityType, $entityId, $changes, $user);

// Logger création
$auditLogService->logCreate($entity, $user);

// Logger mise à jour
$auditLogService->logUpdate($entity, $changes, $user);

// Logger suppression
$auditLogService->logDelete($entity, $user);
```

---

## 📦 Gestion des Stocks

### Alertes de Stock
```
GET /api/products/stock/alerts
```

Retourne:
```json
{
    "low_stock": [...],
    "critical_stock": [...],
    "total_low_stock": 5,
    "total_critical_stock": 2
}
```

### Statistiques de Stock
```
GET /api/products/stock/statistics
```

### Prédictions de Stock
```
GET /api/products/stock/predictions?days=30
```

Pour un produit spécifique:
```
GET /api/products/{id}/stock/prediction?days=30
```

### Mise à jour de Stock
```
PUT /api/products/{id}/stock
Content-Type: application/json

{
    "quantity": 50,
    "reason": "restock"
}
```

### Ajustement de Stock
```
POST /api/products/{id}/stock/adjust
Content-Type: application/json

{
    "adjustment": 10,
    "reason": "sale"
}
```

### Historique de Stock
```
GET /api/products/{id}/stock/history?limit=50
```

### Recommandations
```
GET /api/products/stock/recommendations
```

### Service StockManagementService
```php
// Obtenir les alertes
$alerts = $stockManagementService->getStockAlerts();

// Prédire rupture de stock
$prediction = $stockManagementService->predictStockOut($product, 30);

// Mettre à jour le stock
$product = $stockManagementService->updateStock($product, 50, 'restock');

// Ajuster le stock
$product = $stockManagementService->adjustStock($product, 10, 'sale');
```

### Seuils
- **Stock critique**: < 5 unités
- **Stock faible**: < 10 unités

---

## 🎯 Dashboard

### Endpoint Principal
```
GET /dashboard
```

### Widgets
```
GET /dashboard/widgets/statistics
GET /dashboard/widgets/stock-alerts
GET /dashboard/widgets/recent-logs
GET /dashboard/widgets/recent-products
GET /dashboard/widgets/recommendations
```

### Contenu du Dashboard
- Statistiques générales (produits, valeur, stock)
- Alertes de stock (critique et faible)
- Statistiques détaillées de stock
- Produits récents
- Top produits par valeur
- Activité récente (logs)
- Prédictions de rupture de stock

---

## 🗄️ Base de Données

### Nouvelle Table: audit_log
```sql
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(255) NOT NULL,
    entity_type VARCHAR(255) NOT NULL,
    entity_id INT DEFAULT NULL,
    changes LONGTEXT DEFAULT NULL,
    user_id VARCHAR(255) NOT NULL,
    user_email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent LONGTEXT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    INDEX IDX_AUDIT_LOG_ENTITY (entity_type, entity_id),
    INDEX IDX_AUDIT_LOG_USER (user_id),
    INDEX IDX_AUDIT_LOG_CREATED_AT (created_at)
);
```

### Nouveau Champ: product.image_filename
```sql
ALTER TABLE product ADD image_filename VARCHAR(255) DEFAULT NULL;
```

---

## 📁 Structure des Fichiers

### Services
- `src/Service/AuditLogService.php` - Service d'audit trail
- `src/Service/ImageService.php` - Service de gestion d'images
- `src/Service/PdfExportService.php` - Service d'export PDF
- `src/Service/StockManagementService.php` - Service de gestion des stocks

### Contrôleurs
- `src/Controller/Api/ProductApiController.php` - API REST produits
- `src/Controller/AuditLogController.php` - Contrôleur audit trail
- `src/Controller/DashboardController.php` - Contrôleur dashboard

### Sécurité
- `src/Security/RateLimiterListener.php` - Listener rate limiting

### Entités
- `src/Entity/AuditLog.php` - Entité log d'audit
- `src/Entity/Product.php` - Entité produit (avec image_filename)

### Repositories
- `src/Repository/AuditLogRepository.php` - Repository audit log
- `src/Repository/ProductRepository.php` - Repository produit (avec cache)

### Templates
- `templates/audit_log/index.html.twig` - Liste des logs
- `templates/audit_log/show.html.twig` - Détails d'un log
- `templates/dashboard/index.html.twig` - Dashboard principal

### Configuration
- `config/packages/cache.yaml` - Configuration cache
- `config/packages/rate_limiter.yaml` - Configuration rate limiting
- `config/packages/framework.yaml` - Configuration framework (file_uploads)
- `config/services.yaml` - Configuration services

### Migrations
- `migrations/Version20260611013000.php` - Migration pour audit_log et image_filename

---

## 🔧 Configuration Requise

### Extensions PHP
- `gd` - Pour le redimensionnement d'images
- `fileinfo` - Pour la validation des types de fichiers

### Répertoires
- `public/uploads/products/` - Répertoire pour les images de produits

### Variables d'environnement
- `APP_SECRET` - Clé secrète Symfony

---

## 🚀 Mise en Production

### Étapes
1. Exécuter les migrations:
   ```bash
   php bin/console doctrine:migration:migrate
   ```

2. Créer le répertoire uploads:
   ```bash
   mkdir -p public/uploads/products
   chmod 755 public/uploads/products
   ```

3. Réactiver le rate limiting (optionnel):
   - Décommenter la configuration dans `config/services.yaml`
   - Décommenter l'attribut `#[AsEventListener]` dans `RateLimiterListener.php`

4. Installer DomPDF pour les vrais PDF (optionnel):
   ```bash
   composer require dompdf/dompdf
   ```

5. Vider le cache:
   ```bash
   php bin/console cache:clear
   php bin/console cache:warmup
   ```

---

## 📝 Notes de Développement

### Rate Limiting
Le rate limiting est désactivé temporairement. Pour l'activer:
1. Décommenter la configuration dans `config/services.yaml`
2. Décommenter l'attribut `#[AsEventListener]` dans `RateLimiterListener.php`
3. Vider le cache

### Export PDF
L'export génère actuellement des fichiers HTML. Pour générer de vrais PDF:
1. Installer DomPDF: `composer require dompdf/dompdf`
2. Modifier `PdfExportService` pour utiliser DomPDF

### Cache
Le cache utilise le système de fichiers par défaut. Pour utiliser Redis:
1. Installer Redis
2. Modifier `config/packages/cache.yaml`:
   ```yaml
   app: cache.adapter.redis
   default_redis_provider: redis://localhost
   ```

---

## 🐛 Dépannage

### Erreur: "No such service exists" pour rate limiter
Le rate limiting est désactivé temporairement. Voir la section "Rate Limiting" ci-dessus.

### Erreur: "Directory does not exist" pour uploads
Créer le répertoire: `mkdir -p public/uploads/products`

### Erreur: "GD extension not loaded"
Installer l'extension GD: `sudo apt-get install php-gd` (Linux) ou activer dans php.ini (Windows)

---

## 📞 Support

Pour toute question ou problème, consultez:
- La documentation Symfony: https://symfony.com/doc
- Les logs dans `var/log/`
- Le profiler Symfony: `/_profiler`

---

**Dernière mise à jour:** 11 juin 2026
