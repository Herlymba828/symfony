# Symphony Design System & UI Architecture Guide

## Table des matières

1. [Introduction](#introduction)
2. [Design System](#design-system)
3. [Composants UI](#composants-ui)
4. [Layout & Structure](#layout--structure)
5. [Typographie](#typographie)
6. [Couleurs](#couleurs)
7. [Spacing](#spacing)
8. [Responsive Design](#responsive-design)
9. [Dark Mode](#dark-mode)
10. [Accessibilité](#accessibilité)
11. [Bonnes Pratiques UX](#bonnes-pratiques-ux)
12. [Implémentation Twig](#implémentation-twig)

---

## Introduction

Ce guide documente le Design System de Symphony, une application SaaS B2B de gestion de produits et de stock. Le design s'inspire des standards modernes de produits comme Stripe, Notion et Linear, avec une approche minimaliste, professionnelle et épurée.

### Principes de Design

- **Minimalisme**: Interface épurée sans éléments superflus
- **Professionnalisme**: Design corporate adapté aux entreprises
- **Lisibilité**: Typographie claire et contrastes suffisants
- **Productivité**: Interface optimisée pour l'efficacité
- **Cohérence**: Utilisation systématique du Design System

---

## Design System

### Variables CSS

Le Design System utilise des variables CSS pour garantir la cohérence et faciliter la maintenance.

#### Couleurs Principales

```css
--primary: #2563EB;          /* Bleu principal */
--primary-dark: #1D4ED8;     /* Bleu foncé */
--primary-light: #3B82F6;    /* Bleu clair */
--success: #10B981;          /* Vert succès */
--warning: #F59E0B;          /* Orange avertissement */
--danger: #EF4444;           /* Rouge danger */
--info: #3B82F6;             /* Bleu info */
```

#### Couleurs de Fond et Texte

```css
--bg-primary: #F8FAFC;        /* Fond principal */
--bg-secondary: #FFFFFF;     /* Fond secondaire */
--bg-tertiary: #F1F5F9;      /* Fond tertiaire */
--text-primary: #0F172A;     /* Texte principal */
--text-secondary: #64748B;   /* Texte secondaire */
--text-tertiary: #94A3B8;    /* Texte tertiaire */
```

#### Ombres

```css
--shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
--shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
--shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
--shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
--shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
```

#### Border Radius

```css
--radius-sm: 0.375rem;       /* 6px */
--radius-md: 0.5rem;         /* 8px */
--radius-lg: 0.75rem;        /* 12px */
--radius-xl: 1rem;           /* 16px */
--radius-full: 9999px;       /* Cercle */
```

---

## Composants UI

### Boutons

#### Bouton Principal

```html
<a href="#" class="btn btn-primary">
    <i class="bi bi-plus-lg me-2"></i>
    Nouveau produit
</a>
```

#### Bouton Secondaire

```html
<button class="btn btn-secondary">
    <i class="bi bi-download me-2"></i>
    Exporter
</button>
```

#### Bouton Ghost

```html
<button class="btn btn-ghost">
    <i class="bi bi-x-circle me-2"></i>
    Annuler
</button>
```

#### Variantes

- `btn-primary` - Action principale
- `btn-secondary` - Action secondaire
- `btn-ghost` - Action subtile
- `btn-success` - Action de succès
- `btn-danger` - Action destructive
- `btn-outline-primary` - Bouton avec bordure

#### Tailles

- `btn-sm` - Petit
- `btn-lg` - Grand
- `btn-icon` - Bouton icône carré

### Inputs

#### Input Text

```html
<div class="form-group">
    <label class="form-label required">Nom du produit</label>
    <input type="text" class="form-control" placeholder="Entrez le nom">
</div>
```

#### Select

```html
<div class="form-group">
    <label class="form-label">Catégorie</label>
    <select class="form-select">
        <option value="">Sélectionnez une catégorie</option>
        <option value="1">Électronique</option>
    </select>
</div>
```

#### Search Bar

```html
<div class="search-bar">
    <i class="bi bi-search search-bar-icon"></i>
    <input type="text" class="form-control" placeholder="Rechercher...">
</div>
```

### Cards

#### Card Standard

```html
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Titre de la carte</h3>
    </div>
    <div class="card-body">
        <p>Contenu de la carte</p>
    </div>
    <div class="card-footer">
        <button class="btn btn-primary">Action</button>
    </div>
</div>
```

#### Card Compact

```html
<div class="card card-compact">
    <div class="card-header">
        <h3 class="card-title">Titre compact</h3>
    </div>
    <div class="card-body">
        <p>Contenu compact</p>
    </div>
</div>
```

### Tables

#### Table Standard

```html
<div class="table-container">
    <table class="table">
        <thead>
            <tr>
                <th class="sortable">Nom</th>
                <th class="sortable">Prix</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Produit A</td>
                <td>99.99 €</td>
                <td>
                    <div class="table-actions">
                        <a href="#" class="table-action-btn">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="#" class="table-action-btn">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

#### Table avec Pagination

```html
<div class="card">
    <div class="card-body p-0">
        <div class="table-container">
            <table class="table">
                <!-- Contenu du tableau -->
            </table>
        </div>
    </div>
    <div class="table-pagination">
        <div class="pagination-info">
            Affichage de 1 à 10 sur 50 résultats
        </div>
        <div class="pagination-controls">
            <a href="#" class="pagination-btn">
                <i class="bi bi-chevron-left"></i>
            </a>
            <span class="pagination-btn active">1</span>
            <a href="#" class="pagination-btn">2</a>
            <a href="#" class="pagination-btn">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
</div>
```

### Badges

```html
<span class="badge badge-primary">Primaire</span>
<span class="badge badge-success">Succès</span>
<span class="badge badge-warning">Avertissement</span>
<span class="badge badge-danger">Danger</span>
<span class="badge badge-info">Info</span>
<span class="badge badge-gray">Gris</span>
```

### Alerts

```html
<div class="alert alert-success">
    <i class="bi bi-check-circle alert-icon"></i>
    <div class="alert-content">
        <div class="alert-title">Succès</div>
        <div class="alert-message">Opération réussie</div>
    </div>
</div>
```

### KPI Cards

```html
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon kpi-icon-primary">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
        <div class="kpi-value">1,234</div>
        <div class="kpi-label">Total Produits</div>
        <div class="kpi-trend up">
            <i class="bi bi-arrow-up"></i>
            <span>+12%</span>
        </div>
    </div>
</div>
```

### Modals

```html
<div class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Titre de la modal</h3>
            <button class="modal-close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Contenu de la modal</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost">Annuler</button>
            <button class="btn btn-primary">Confirmer</button>
        </div>
    </div>
</div>
```

### Toast Notifications

```html
<div class="toast-container">
    <div class="toast success">
        <i class="bi bi-check-circle toast-icon"></i>
        <div class="toast-content">
            <div class="toast-title">Succès</div>
            <div class="toast-message">Opération réussie</div>
        </div>
        <button class="toast-close">
            <i class="bi bi-x"></i>
        </button>
    </div>
</div>
```

---

## Layout & Structure

### Structure Principale

```
┌─────────────────────────────────────────┐
│  Sidebar (280px)  │  Main Content      │
│                   │                     │
│  - Brand          │  - Header (64px)   │
│  - Navigation     │                     │
│  - Sections       │  - Page Content     │
│  - Footer         │                     │
│                   │                     │
└─────────────────────────────────────────┘
```

### Sidebar

```html
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-logo">S</div>
        <span class="sidebar-brand-text">Symphony</span>
    </div>
    
    <nav class="sidebar-nav">
        <div class="sidebar-section">
            <div class="sidebar-section-title">Principal</div>
            <a href="#" class="sidebar-link active">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="sidebar-link">
                <i class="bi bi-box-seam"></i>
                <span>Produits</span>
            </a>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        <!-- User info -->
    </div>
</aside>
```

### Header

```html
<header class="header">
    <div class="header-left">
        <button class="mobile-menu-btn">
            <i class="bi bi-list"></i>
        </button>
        <div class="header-search">
            <i class="bi bi-search header-search-icon"></i>
            <input type="text" placeholder="Rechercher...">
        </div>
    </div>
    
    <div class="header-right">
        <div class="header-actions">
            <button class="header-action-btn">
                <i class="bi bi-bell"></i>
            </button>
        </div>
        <div class="header-user">
            <div class="header-user-avatar">JD</div>
            <div class="header-user-info">
                <div class="header-user-name">John Doe</div>
                <div class="header-user-email">john@example.com</div>
            </div>
        </div>
    </div>
</header>
```

---

## Typographie

### Police

- **Font**: Inter (Google Fonts)
- **Fallback**: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto

### Tailles

```css
--text-xs: 0.75rem;     /* 12px */
--text-sm: 0.875rem;    /* 14px */
--text-base: 1rem;      /* 16px */
--text-lg: 1.125rem;    /* 18px */
--text-xl: 1.25rem;     /* 20px */
--text-2xl: 1.5rem;     /* 24px */
--text-3xl: 1.875rem;   /* 30px */
--text-4xl: 2.25rem;    /* 36px */
```

### Weights

```css
--font-light: 300;
--font-normal: 400;
--font-medium: 500;
--font-semibold: 600;
--font-bold: 700;
```

### Utilisation

```html
<h1>Titre H1 - 36px Bold</h1>
<h2>Titre H2 - 30px Semibold</h2>
<h3>Titre H3 - 24px Semibold</h3>
<p>Texte paragraphe - 16px Normal</p>
<small>Texte petit - 14px Normal</small>
```

---

## Couleurs

### Palette Principale

| Nom | Hex | Usage |
|-----|-----|-------|
| Primary | #2563EB | Actions principales, liens |
| Success | #10B981 | États positifs, validation |
| Warning | #F59E0B | Avertissements, attention |
| Danger | #EF4444 | Erreurs, actions destructives |
| Info | #3B82F6 | Informations, notifications |

### Grayscale

| Nom | Hex | Usage |
|-----|-----|-------|
| Gray 50 | #F8FAFC | Fond principal |
| Gray 100 | #F1F5F9 | Fond secondaire |
| Gray 200 | #E2E8F0 | Bordures |
| Gray 400 | #94A3B8 | Texte tertiaire |
| Gray 500 | #64748B | Texte secondaire |
| Gray 900 | #0F172A | Texte principal |

### Utilisation des Couleurs

```css
/* Fond */
background: var(--bg-primary);      /* Fond principal */
background: var(--bg-secondary);   /* Fond cartes */
background: var(--bg-tertiary);   /* Fond sections */

/* Texte */
color: var(--text-primary);        /* Titres, texte important */
color: var(--text-secondary);      /* Texte normal */
color: var(--text-tertiary);       /* Texte secondaire */

/* Bordures */
border-color: var(--border-light);  /* Bordures légères */
border-color: var(--border-medium); /* Bordures moyennes */
```

---

## Spacing

### Système de Spacing (Base 8px)

```css
--space-1: 0.25rem;   /* 4px */
--space-2: 0.5rem;    /* 8px */
--space-3: 0.75rem;   /* 12px */
--space-4: 1rem;      /* 16px */
--space-5: 1.25rem;   /* 20px */
--space-6: 1.5rem;    /* 24px */
--space-8: 2rem;      /* 32px */
--space-10: 2.5rem;   /* 40px */
--space-12: 3rem;     /* 48px */
--space-16: 4rem;     /* 64px */
```

### Utilisation

```html
<!-- Marges -->
<div class="mb-4">Margin bottom 16px</div>
<div class="mt-6">Margin top 24px</div>
<div class="mx-auto">Margin horizontal auto</div>

<!-- Padding -->
<div class="p-4">Padding 16px</div>
<div class="px-6">Padding horizontal 24px</div>
<div class="py-8">Padding vertical 32px</div>

<!-- Gaps -->
<div class="d-flex gap-3">Gap 12px</div>
<div class="d-flex gap-4">Gap 16px</div>
```

---

## Responsive Design

### Breakpoints

| Nom | Largeur | Usage |
|-----|---------|-------|
| Mobile | < 640px | Smartphones |
| Tablet | 641px - 1024px | Tablettes |
| Laptop | 1025px - 1440px | Ordinateurs portables |
| Desktop | > 1441px | Écrans larges |

### Comportements Responsive

#### Sidebar

- **Mobile**: Cachée, accessible via drawer
- **Tablet**: Collapsée (icônes seulement)
- **Desktop/Laptop**: Pleine largeur

#### KPI Grid

- **Mobile**: 1 colonne
- **Tablet**: 2 colonnes
- **Laptop**: 2 colonnes
- **Desktop**: 4 colonnes

#### Tables

- **Mobile**: Scroll horizontal
- **Tablet+**: Tableau complet

### Media Queries

```css
/* Mobile */
@media (max-width: 640px) {
    .sidebar {
        transform: translateX(-100%);
    }
    .kpi-grid {
        grid-template-columns: 1fr;
    }
}

/* Tablet */
@media (min-width: 641px) and (max-width: 1024px) {
    .sidebar {
        width: var(--sidebar-width-collapsed);
    }
    .kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Desktop */
@media (min-width: 1441px) {
    .kpi-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}
```

---

## Dark Mode

### Activation

Le dark mode est activé via l'attribut `data-theme="dark"` sur l'élément `<html>` ou `<body>`.

```html
<html data-theme="dark">
```

### Variables Dark Mode

```css
[data-theme="dark"] {
    --bg-primary: #0F172A;
    --bg-secondary: #1E293B;
    --bg-tertiary: #334155;
    --text-primary: #F8FAFC;
    --text-secondary: #94A3B8;
    --text-tertiary: #64748B;
    --border-light: #334155;
    --border-medium: #475569;
}
```

### Toggle Dark Mode

```javascript
function toggleDarkMode() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
}

// Initialisation
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
```

---

## Accessibilité

### Standards WCAG AA

- **Contraste**: Ratio de contraste minimum 4.5:1 pour le texte normal
- **Focus**: États de focus visibles pour tous les éléments interactifs
- **Navigation**: Navigation au clavier complète
- **ARIA**: Utilisation des attributs AIA appropriés

### Bonnes Pratiques

#### Focus Visible

```css
.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-100);
}
```

#### Navigation au Clavier

```html
<!-- Utilisation de tabindex pour les éléments non interactifs -->
<div tabindex="0" role="button" aria-label="Action">
    Contenu
</div>
```

#### Labels Accessibles

```html
<!-- Toujours associer un label à un input -->
<label for="email" class="form-label">Email</label>
<input type="email" id="email" class="form-control" aria-required="true">
```

#### ARIA Labels

```html
<!-- Icônes avec texte alternatif -->
<button class="btn btn-icon" aria-label="Supprimer">
    <i class="bi bi-trash"></i>
</button>
```

---

## Bonnes Pratiques UX

### Hiérarchie Visuelle

1. **Titre de page** (H1) - Le plus important
2. **Sous-titres** (H2, H3) - Sections
3. **Actions principales** - Boutons primary
4. **Actions secondaires** - Boutons secondary/ghost
5. **Contenu** - Texte, tableaux, cards

### Feedback Utilisateur

#### États de Chargement

```html
<button class="btn btn-primary btn-loading">
    Chargement...
</button>
```

#### Messages de Succès

```html
<div class="toast success">
    <i class="bi bi-check-circle toast-icon"></i>
    <div class="toast-content">
        <div class="toast-title">Succès</div>
        <div class="toast-message">Produit créé avec succès</div>
    </div>
</div>
```

#### Messages d'Erreur

```html
<div class="alert alert-danger">
    <i class="bi bi-x-circle alert-icon"></i>
    <div class="alert-content">
        <div class="alert-title">Erreur</div>
        <div class="alert-message">Une erreur est survenue</div>
    </div>
</div>
```

### Confirmation des Actions Destructives

Toujours demander confirmation avant les actions irréversibles :

```html
<button class="btn btn-danger" 
        data-bs-toggle="modal" 
        data-bs-target="#deleteModal">
    Supprimer
</button>

<div class="modal" id="deleteModal">
    <div class="modal-header">
        <h3 class="modal-title">Confirmer la suppression</h3>
    </div>
    <div class="modal-body">
        <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
        <p class="text-gray-500">Cette action est irréversible.</p>
    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost">Annuler</button>
        <button class="btn btn-danger">Supprimer</button>
    </div>
</div>
```

### États Vides

Afficher des messages clairs quand il n'y a pas de données :

```html
<div class="text-center py-8">
    <i class="bi bi-inbox text-gray-400 fs-1 mb-3 d-block"></i>
    <p class="text-gray-500 mb-0">Aucun produit trouvé</p>
    <a href="#" class="btn btn-primary mt-3">
        <i class="bi bi-plus-lg me-2"></i>
        Créer un produit
    </a>
</div>
```

---

## Implémentation Twig

### Structure de Template

```twig
{% extends 'base.html.twig' %}

{% block title %}Titre de la page - Symphony{% endblock %}

{% block body %}
<div class="main-content-wrapper">
    <!-- Page Header -->
    <div class="page-header mb-6">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h2 fw-bold text-gray-900 mb-1">Titre</h1>
                <p class="text-gray-500 mb-0">Description</p>
            </div>
            <div class="d-flex gap-3">
                <a href="#" class="btn btn-secondary">Action secondaire</a>
                <a href="#" class="btn btn-primary">Action principale</a>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="card">
        <div class="card-body">
            <!-- Contenu -->
        </div>
    </div>
</div>
{% endblock %}
```

### Macros Utiles

#### Macro pour les KPI Cards

```twig
{% macro kpi_card(icon, value, label, trend, trend_value) %}
<div class="kpi-card">
    <div class="kpi-header">
        <div class="kpi-icon kpi-icon-{{ icon }}">
            <i class="bi bi-{{ icon }}"></i>
        </div>
    </div>
    <div class="kpi-value">{{ value }}</div>
    <div class="kpi-label">{{ label }}</div>
    <div class="kpi-trend {{ trend }}">
        <i class="bi bi-arrow-{{ trend }}"></i>
        <span>{{ trend_value }}</span>
    </div>
</div>
{% endmacro %}
```

#### Macro pour les Badges de Statut

```twig
{% macro status_badge(status) %}
    {% if status == 'active' %}
        <span class="badge badge-success">Actif</span>
    {% elseif status == 'inactive' %}
        <span class="badge badge-gray">Inactif</span>
    {% elseif status == 'pending' %}
        <span class="badge badge-warning">En attente</span>
    {% else %}
        <span class="badge badge-danger">Erreur</span>
    {% endif %}
{% endmacro %}
```

### Filtres Twig Personnalisés

```php
// src/Twig/AppExtension.php
namespace App\Twig;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('format_price', [$this, 'formatPrice']),
            new TwigFilter('format_date', [$this, 'formatDate']),
        ];
    }

    public function formatPrice(float $price): string
    {
        return number_format($price, 2, ',', ' ') . ' €';
    }

    public function formatDate(\DateTimeInterface $date): string
    {
        return $date->format('d/m/Y H:i');
    }
}
```

---

## Ressources

### Liens Utiles

- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.3/)
- [Bootstrap Icons](https://icons.getbootstrap.com/)
- [Inter Font](https://fonts.google.com/specimen/Inter)
- [WCAG Guidelines](https://www.w3.org/WAI/WCAG21/quickref/)

### Fichiers du Projet

- `public/css/app.css` - Styles principaux et Design System
- `templates/base.html.twig` - Layout principal
- `templates/dashboard/index.html.twig` - Dashboard
- `templates/product/index.html.twig` - Gestion des produits
- `templates/category/index.html.twig` - Gestion des catégories
- `templates/audit_log/index.html.twig` - Audit logs

---

## Conclusion

Ce Design System a été conçu pour offrir une expérience utilisateur professionnelle, cohérente et accessible. En suivant ces lignes directrices, vous garantirez une interface utilisateur de haute qualité qui répond aux standards modernes des applications SaaS B2B.

Pour toute question ou suggestion d'amélioration, n'hésitez pas à contacter l'équipe de développement.
