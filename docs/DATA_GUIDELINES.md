# Règles de Gestion des Données

## 1. Introduction
Ce document décrit les règles de normalisation et d'intégrité des données du projet Symphony.

---

## 2. Entités et Règles de Validation

### 2.1 Produit (`Product`)
| Champ           | Type         | Règles                                                                 |
|-----------------|--------------|-------------------------------------------------------------------------|
| `name`          | String(255) | Obligatoire, min 2, max 255 caractères                              |
| `brand`         | String(255) | Optionnel, max 255 caractères                                          |
| `model`         | String(255) | Optionnel, max 255 caractères                                          |
| `description`   | Text         | Obligatoire                                                          |
| `price`         | Decimal(10,2)| Obligatoire, positif                                                  |
| `quantity`      | Int          | Obligatoire, >=0                                                    |

### 2.2 Catégorie (`Category`)
| Champ           | Type         | Règles                                                                 |
|-----------------|--------------|-------------------------------------------------------------------------|
| `name`          | String(255) | Obligatoire, min 2, max 255 caractères, unique par `slug`          |
| `slug`         | String(255) | Obligatoire, regex `/^[a-z0-9]+(?:-[a-z0-9]+)*$/`, unique       |
| `color`         | String(7)   | Optionnel, regex `/#[0-9A-Fa-f]{6}/`                                  |
| `icon`          | String(50)  | Optionnel, max 50 caractères                                           |
| `position`       | Int          | >=0                                                                     |

---

## 3. Mécanismes de Cohérence des Données

### 3.1 Timestamps Automatisés
Les champs `createdAt` et `updatedAt` sont automatiquement gérés par l'événement Doctrine `TimestampableSubscriber` :
- `createdAt: Valeur initialisée à la création (`prePersist`)
- `updatedAt: Mise à jour à chaque modification (`preUpdate`)

### 3.2 Vérification de la Cohérence du Stock
Pour vérifier et corriger la cohérence entre la quantité stockée dans `Product` et l'historique `StockMovement`, utilisez la commande :
```bash
php bin/console app:check-data-consistency
# Pour corriger automatiquement les incohérences :
php bin/console app:check-data-consistency --fix
```

---

## 4. Historique des Modifications
Toutes les modifications sont loggées via l'audit trail.

## 5. Validation des Données
Les contraintes de validation sont définies via `Symfony/Validator`.
