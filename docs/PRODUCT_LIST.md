# Documentation de la Liste des Produits

## 1. Emplacement et Stockage
Les produits sont stockés **en base de données** dans la table `product` (gérée par Doctrine ORM via l'entité `App\Entity\Product`).

## 2. Structure des Données Produit
| Champ           | Type           | Description                                                                 |
|-----------------|----------------|-----------------------------------------------------------------------------|
| `id`            | int (auto-inc) | Identifiant unique du produit                                               |
| `name`          | string(255)    | Nom du produit (obligatoire, 2-255 caractères)                             |
| `brand`         | string(255)    | Marque (optionnelle)                                                        |
| `model`         | string(255)    | Modèle/référence (optionnelle)                                             |
| `description`   | text           | Description du produit (obligatoire)                                       |
| `price`         | decimal(10,2)  | Prix unitaire en euros (obligatoire, positif)                              |
| `quantity`      | int            | Quantité disponible en stock (>=0, 0 = rupture)                            |
| `imageFilename` | string(255)    | Nom de fichier image (optionnel, stocké dans `/public/uploads/products/`)  |
| `category`      | Category|null  | Catégorie associée (relation ManyToOne vers Category)                      |
| `createdAt`     | DateTimeImmutable | Date de création du produit                                               |
| `updatedAt`     | DateTimeImmutable | Date de dernière modification                                             |

## 3. Accès Frontend
- **Route React** : `/products` (défini dans `assets/src/App.tsx`)
- **Composant d'affichage** : `assets/src/pages/ProductsPage.tsx`
  - Affiche une table avec : Nom, Marque, Modèle, Prix, Quantité, Statut (En Stock / Stock Bas)
  - Barre de recherche par nom/marque/modèle
  - Actions : Ajouter/Retirer du stock, Modifier, Supprimer

## 4. API Backend
Les endpoints REST sont disponibles sous `/api/products` :
- **GET /api/products** : Récupérer la liste paginée des produits
  - Paramètres : `page`, `limit`, `search`
  - Permissions : `ROLE_USER`
- **GET /api/products/{id}** : Récupérer un produit par son ID
- **POST /api/products** : Créer un nouveau produit (permissions : `ROLE_MANAGER`)
- **PUT /api/products/{id}** : Mettre à jour un produit (permissions : `ROLE_MANAGER`)
- **DELETE /api/products/{id}** : Supprimer un produit (permissions : `ROLE_MANAGER`)

L'entité Product utilise également **API Platform** pour des endpoints supplémentaires (auto-générés).

## 5. Gestion du Stock
Les modifications du stock sont tracées via l'entité `StockMovement` :
- Ajouter du stock : `POST /api/stock/add/{productId}`
- Retirer du stock : `POST /api/stock/remove/{productId}`

## 6. Documentation Complémentaire
- `docs/DATA_GUIDELINES.md` : Règles de gestion des données
- `tests/Entity/ProductEntityTest.php` : Tests unitaires de l'entité Product
