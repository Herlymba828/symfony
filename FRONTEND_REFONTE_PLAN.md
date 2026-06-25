# Plan de Refonte Frontend Complète

## 1. Analyse du Backend & API

### Backend Fonctionnalités Débordées
- ✅ Gestion de Produits (CRUD complet)
- ✅ Gestion de Catégories
- ✅ Gestion de Stock (mouvements traçables)
- ✅ Système de Tickets complet (avec assignment et résolution)
- ✅ Authentification JWT
- ✅ Multi-tenants
- ✅ Audit Logs
- ✅ API REST Dashboard
- ✅ API REST Products (nouvellement créé)
- ✅ API REST Stock (nouvellement créé)
- ✅ Real-Time (Mercure prêt à l'emploi)

### Points Forts du Backend
- Architecture propre (Controllers → Services → Repositories)
- Système de voters pour autorisation
- Messenger pour traitement asynchrone
- Multi-tenants natif

## 2. Audit du Frontend Actuel

### Faiblesses Identifiées
- Pas de typage statique
- Architecture monolithique (app.js unique)
- Pas de gestion d'état centralisée
- Pas de tests automatisés
- Intégration API limitée

## 3. Nouvelle Architecture Frontend

### Pile Technologique Choisie
| Catégorie | Choix | Raison |
|-----------|-------|--------|
| **Bundler** | Webpack Encore | Déjà intégré à Symfony, stable |
| **Langage** | TypeScript | Typage statique, réduit les bugs |
| **Framework UI** | React 18 | Écosystème riche, scalable |
| **Gestion d'État** | Zustand | Léger, simple, performant |
| **Charts** | Chart.js (upgrade) | Déjà présent, compatible |
| **Notifications** | Sonner (nouveau) | Notifications toast moderne |
| **Requêtes API** | React Query | Caching, synchronisation |
| **Formulaires** | React Hook Form | Performant, typé |
| **Validation** | Zod | Typage + validation |

## 4. Structure des Dossiers Proposée
```
assets/
├── tsconfig.json
├── src/
│   ├── components/
│   │   ├── ui/               # Composants atomiques (Button, Card, etc.)
│   │   ├── dashboard/
│   │   ├── products/
│   │   └── tickets/
│   ├── hooks/
│   ├── services/
│   │   ├── api.ts
│   │   └── mercure.ts
│   ├── store/
│   │   └── useAppStore.ts
│   ├── types/
│   └── index.tsx
└── styles/
    └── main.scss
```

## 5. Étapes de Mise en Œuvre

### Phase 1: Configuration Initiale
1. Mise à jour des dépendances
2. Configuration TypeScript
3. Intégration React + React DOM
4. Configuration React Query et Zustand

### Phase 2: Services API
1. Client API TypeScript (avec typage)
2. Intégration Mercure pour temps réel
3. Gestion des erreurs

### Phase 3: Composants UI
1. Design System (réutilisable)
2. Composants Dashboard (cards, charts)
3. Composants Products, Tickets, etc.

### Phase 4: Intégration
1. Intégration progressive dans Twig
2. Tests end-to-end
3. Optimisation des performances
