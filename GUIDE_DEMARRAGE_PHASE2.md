# 🚀 GUIDE DE DÉMARRAGE - PHASE 2

## 📋 Pré-requis

✅ Phase 1 terminée  
⏳ MySQL démarré  
⏳ Migrations à exécuter  

---

## 🎯 ÉTAPES D'INSTALLATION

### 1. Démarrer les services

```bash
# Démarrer MySQL (Windows)
net start MySQL80

# Vérifier que le serveur PHP tourne
# Il devrait être déjà lancé sur localhost:8000
```

### 2. Exécuter les migrations

```bash
# Appliquer les nouvelles migrations (catégories)
php bin/console doctrine:migrations:migrate

# Vérifier le schéma
php bin/console doctrine:schema:validate
```

### 3. Initialiser les données

```bash
# Créer les catégories et associer les produits
php scripts/init_phase2.php
```

**Résultat attendu:**
```
🚀 Initialisation de la Phase 2...

1️⃣  Création des catégories...
   ✅ Catégorie 'Électronique' créée
   ✅ Catégorie 'Audio' créée
   ✅ Catégorie 'Accessoires' créée
   ✅ Catégorie 'Maison connectée' créée

2️⃣  Mise à jour des produits existants...
   ✅ Produit 'iPhone 15 Pro Max' → Catégorie 'electronique'
   ...

✅ Initialisation terminée!
```

### 4. Vérifier l'application

1. Accédez à http://localhost:8000
2. Connectez-vous avec `admin@symphony.local` / `password123`
3. Vérifiez que les produits ont des catégories

---

## 🎨 NOUVELLES FONCTIONNALITÉS DISPONIBLES

### ✅ Gestion des Catégories

#### Créer une catégorie
```
URL: /categories/new (à créer)

Champs:
- Nom
- Slug (auto-généré)
- Description
- Couleur (#hex)
- Icône Bootstrap
- Position
- Active (oui/non)
```

#### Filtrer par catégorie
```
Les produits peuvent maintenant être filtrés par catégorie
dans la recherche avancée
```

### ✅ Statistiques par Catégorie

Le dashboard affiche maintenant:
- Nombre de produits par catégorie
- Valeur totale par catégorie
- Stock total par catégorie
- Graphiques de répartition (à venir)

### ✅ API Améliorée

```bash
# Recherche avec catégorie
GET /api/products/search?q=iphone&category=electronique

# Export par catégorie
GET /products/export?format=csv&category=audio
```

---

## 🔧 DÉVELOPPEMENT PHASE 2

### Fonctionnalité 1: Controller pour Catégories

```bash
# Générer le contrôleur
php bin/console make:controller CategoryController
```

**Routes à implémenter:**
```php
GET    /categories              // Liste
GET    /categories/new          // Formulaire création
POST   /categories/new          // Traitement création
GET    /categories/{slug}       // Détails
GET    /categories/{id}/edit    // Formulaire modification
POST   /categories/{id}/edit    // Traitement modification
POST   /categories/{id}/delete  // Suppression
```

### Fonctionnalité 2: Mouvements de Stock

```bash
# 1. Créer l'entité
php bin/console make:entity StockMovement

# 2. Générer la migration
php bin/console make:migration

# 3. Exécuter la migration
php bin/console doctrine:migrations:migrate

# 4. Créer le service
php bin/console make:service StockService

# 5. Créer le contrôleur
php bin/console make:controller StockController
```

**Structure StockMovement:**
```php
class StockMovement {
    private int $id;
    private Product $product;
    private string $type;        // IN, OUT, ADJUSTMENT
    private int $quantity;
    private int $previousQuantity;
    private int $newQuantity;
    private ?string $reason;
    private User $user;
    private DateTimeImmutable $createdAt;
}
```

### Fonctionnalité 3: Alertes Email

```bash
# 1. Installer le bundle mailer
composer require symfony/mailer
composer require symfony/sendgrid-mailer  # ou autre provider

# 2. Configurer dans .env
MAILER_DSN=smtp://localhost:1025

# 3. Créer le service
php bin/console make:service EmailAlertService

# 4. Créer les templates
templates/emails/low_stock_alert.html.twig
templates/emails/critical_stock_alert.html.twig
```

**Service EmailAlertService:**
```php
class EmailAlertService {
    public function sendLowStockAlert(Product $product): void
    {
        $email = (new Email())
            ->from('noreply@symphony.local')
            ->to('admin@symphony.local')
            ->subject('⚠️ Stock faible: ' . $product->getName())
            ->html($this->renderEmail($product));
        
        $this->mailer->send($email);
    }
}
```

### Fonctionnalité 4: Historique Audit

```bash
# 1. Créer l'entité
php bin/console make:entity ProductHistory

# 2. Créer le listener
php bin/console make:listener ProductAuditListener
```

**Enregistrement automatique:**
```php
// Doctrine lifecycle events
- preUpdate  → Enregistre avant modification
- postUpdate → Enregistre après modification
- postPersist → Enregistre création
- preRemove → Enregistre suppression
```

### Fonctionnalité 5: Filtres Avancés

**Template avec filtres:**
```twig
{# templates/product/search.html.twig #}
<form method="get" action="{{ path('product_search') }}">
    <input type="text" name="q" placeholder="Rechercher...">
    
    <select name="category">
        <option value="">Toutes catégories</option>
        {% for category in categories %}
            <option value="{{ category.id }}">{{ category.name }}</option>
        {% endfor %}
    </select>
    
    <input type="number" name="min_price" placeholder="Prix min">
    <input type="number" name="max_price" placeholder="Prix max">
    
    <select name="stock_status">
        <option value="">Tous</option>
        <option value="normal">Normal (≥10)</option>
        <option value="low">Faible (5-9)</option>
        <option value="critical">Critique (<5)</option>
        <option value="out">Rupture (0)</option>
    </select>
    
    <button type="submit">Filtrer</button>
</form>
```

---

## 📊 TESTS FONCTIONNELS

### Test 1: Créer une catégorie
```
1. Aller sur /categories/new
2. Remplir le formulaire:
   - Nom: "Wearables"
   - Description: "Montres et bracelets connectés"
   - Couleur: #28a745
   - Icône: watch
3. Sauvegarder
4. Vérifier que la catégorie apparaît dans la liste
```

### Test 2: Associer un produit à une catégorie
```
1. Éditer un produit
2. Sélectionner une catégorie dans le menu déroulant
3. Sauvegarder
4. Vérifier dans les détails du produit
5. Vérifier dans la page catégorie
```

### Test 3: Filtrer par catégorie
```
1. Sur la page produits
2. Cliquer sur une catégorie
3. Vérifier que seuls les produits de cette catégorie s'affichent
4. Vérifier le compteur de résultats
```

### Test 4: Exporter avec catégorie
```
1. Exporter en CSV
2. Ouvrir le fichier
3. Vérifier que la colonne catégorie est présente
4. Vérifier les données
```

### Test 5: Statistiques par catégorie
```
1. Aller sur /products/analytics
2. Vérifier le tableau des stats par catégorie
3. Vérifier les valeurs calculées
4. Tester les graphiques (si implémentés)
```

---

## 🐛 DÉPANNAGE

### Problème: Migration échoue
```bash
# Vérifier la connexion
php bin/console doctrine:database:create

# Réinitialiser les migrations
php bin/console doctrine:migrations:sync-metadata-storage

# Ré-exécuter
php bin/console doctrine:migrations:migrate
```

### Problème: Les catégories ne s'affichent pas
```bash
# Vérifier les données
php bin/console dbal:run-sql "SELECT * FROM category"

# Ré-exécuter l'initialisation
php scripts/init_phase2.php
```

### Problème: Erreur de relation
```bash
# Vérifier le schéma
php bin/console doctrine:schema:update --dump-sql

# Si nécessaire, forcer la mise à jour
php bin/console doctrine:schema:update --force
```

---

## 📚 RESSOURCES UTILES

### Documentation Symfony
- [Forms](https://symfony.com/doc/current/forms.html)
- [Validation](https://symfony.com/doc/current/validation.html)
- [Events](https://symfony.com/doc/current/event_dispatcher.html)
- [Email](https://symfony.com/doc/current/mailer.html)

### Packages recommandés
```bash
# Pagination
composer require knplabs/knp-paginator-bundle

# Upload d'images
composer require vich/uploader-bundle

# API
composer require api-platform/core

# Tests
composer require --dev symfony/test-pack
```

---

## ✅ CHECKLIST PHASE 2

### Semaine 1
- [ ] CategoryController complet
- [ ] Templates catégories
- [ ] Filtrage par catégorie
- [ ] Tests catégories

### Semaine 2
- [ ] StockMovement entity + service
- [ ] Interface gestion stock
- [ ] Alertes email configurées
- [ ] Templates emails

### Semaine 3
- [ ] ProductHistory + audit
- [ ] Filtres avancés
- [ ] Dashboard analytics
- [ ] Graphiques Chart.js

### Semaine 4
- [ ] Tests unitaires
- [ ] Tests fonctionnels
- [ ] Documentation complète
- [ ] Optimisations

---

**Bon développement ! 🚀**

Pour toute question, consultez:
- `IMPLEMENTATION_COMPLETE.md` - État complet
- `CHECKLIST_OPTIMISATION.md` - Roadmap complète
- `AUDIT_FRONTEND_COMPLET.md` - Frontend details