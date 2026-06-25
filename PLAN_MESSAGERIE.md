# Plan d'Intégration de la Fonctionnalité de Messagerie

## 📋 Table des Matières
1. [Audit Préalable de l'Architecture UI/UX](#1-audit-préalable-de-larchitecture-uiux)
2. [Conception des Parcours Utilisateur](#2-conception-des-parcours-utilisateur)
3. [Maquettes Wireframes et Haute Fidélité](#3-maquettes-wireframes-et-haute-fidélité)
4. [Intégration Technique](#4-intégration-technique)
5. [Tests Utilisateurs](#5-tests-utilisateurs)
6. [Documentation](#6-documentation)
7. [Vérification Performances et Sécurité](#7-vérification-performances-et-sécurité)

---

## 1. Audit Préalable de l'Architecture UI/UX

### 1.1 État Actuel
- ✅ Design System complet et cohérent (voir `DESIGN_SYSTEM_GUIDE.md`)
- ✅ Layout principal avec sidebar, header et main content
- ✅ Composants réutilisables existants: cards, tables, modals, alerts, badges
- ✅ Responsive design déjà implémenté
- ✅ Accessibilité WCAG 2.1 AA déjà prise en compte
- ✅ Notifications entity déjà existante (`Notification.php`)
- ✅ Ticket comments déjà implémentés (`TicketComment.php`)

### 1.2 Points d'Intégration Pertinents
1. **Sidebar**: Ajouter un lien "Messagerie" dans la section "Principal"
2. **Header**: Améliorer le bouton notifications avec badge de compteur
3. **Tickets**: Ajouter un onglet de chat/commentaires enrichi sur chaque ticket
4. **Produits/Stock**: Possibilité d'ajouter des commentaires sur des éléments spécifiques
5. **Profil Utilisateur**: Ajouter des paramètres de notifications et de confidentialité

### 1.3 Charte Graphique à Respecter
- Couleurs principales: `#2563EB` (bleu), `#10B981` (vert), `#F59E0B` (orange), `#EF4444` (rouge)
- Police: Inter (Google Fonts)
- Espacement: Base 8px
- Icônes: Bootstrap Icons
- Layout: 3 colonnes pour la messagerie (conversations, chat, infos)

---

## 2. Conception des Parcours Utilisateur

### 2.1 Parcours Principal: Envoi/Réception de Messages
```
Utilisateur → Clique sur "Messagerie" dans sidebar
→ Voir liste des conversations triées par date
→ Sélectionne une conversation
→ Voir l'historique des messages
→ Écrire un message dans le champ de saisie
→ Cliquer sur "Envoyer"
→ Message apparaît en temps réel dans le chat
→ Notification envoyée au(x) destinataire(s)
```

### 2.2 Parcours: Consultation des Notifications
```
Utilisateur → Clique sur l'icône cloche dans le header
→ Voir le dropdown des notifications
→ Filtrer par "Non lues" / "Toutes"
→ Cliquer sur une notification pour accéder au contenu associé
→ Marquer comme lu automatiquement
```

### 2.3 Parcours: Ajout de Commentaires sur un Élément
```
Utilisateur → Accède à un produit/ticket/stock
→ Trouve la section "Commentaires"
→ Écrire un commentaire
→ Optionnel: Marquer comme interne (seulement pour l'équipe support)
→ Envoyer
→ Commentaire apparaît avec l'avatar de l'auteur et la date
```

### 2.4 Parcours: Gestion des Paramètres de Confidentialité
```
Utilisateur → Accède à son profil
→ Onglet "Paramètres de notifications"
→ Choisir les canaux (in-app, email)
→ Configurer les types de notifications à recevoir
→ Sauvegarder
```

---

## 3. Maquettes Wireframes et Haute Fidélité

### 3.1 Wireframe - Page de Messagerie
```
┌─────────────────────────────────────────────────────────────────┐
│  [Logo] Symphony                [🔍] [🔔] [⚙] [Utilisateur]   │
├──────────┬──────────────────────────────────────────────────────┤
│Dashboard │ ┌──────────────────────────────────────────────────┐ │
│Produits  │ │ Conversation 1 (John)       [👤] [V] 12:34     │ │
│Catégories│ │ Dernier message...                          ● 2 │ │
│Tickets   │ ├──────────────────────────────────────────────────┤ │
│Stock     │ │ Conversation 2 (Équipe)    [👥] [V] 11:20     │ │
│Messagerie│ │ Dernier message...                             │ │
│...       │ ├──────────────────────────────────────────────────┤ │
│          │ │                                                  │ │
│          │ │ ┌──────────────────────────────────────────────┐│ │
│          │ │ │ [Avatar] John              12:34            ││ │
│          │ │ │ Salut, tu as vu le nouveau produit ?        ││ │
│          │ │ │                                              ││ │
│          │ │ │              [Avatar] Vous                  ││ │
│          │ │ │              Oui, il a l'air sympa !        ││ │
│          │ │ │                                              ││ │
│          │ └──────────────────────────────────────────────┘│ │
│          │ ┌──────────────────────────────────────────────┐│ │
│          │ │ [📎] Écrire un message...          [Envoyer] ││ │
│          │ └──────────────────────────────────────────────┘│ │
│          └──────────────────────────────────────────────────┘ │
└──────────┴──────────────────────────────────────────────────────┘
```

### 3.2 Maquette Haute Fidélité - Principales Caractéristiques
- **Responsive**: 
  - Desktop: 3 colonnes (conversations, chat, détails)
  - Tablette: 2 colonnes (conversations + chat)
  - Mobile: 1 colonne avec navigation imbriquée
- **Accessibilité**:
  - ARIA labels sur tous les éléments interactifs
  - Contraste suffisant
  - Navigation au clavier complète
  - Annonces pour les nouveaux messages
- **États Visuels**:
  - Badge pour les conversations non lues
  - Indicateur de saisie ("John est en train d'écrire...")
  - États de chargement pour l'envoi des messages
  - Confirmations visuelles pour les actions

---

## 4. Intégration Technique

### 4.1 Modèle de Données
Créer/Modifier les entités suivantes:

1. **Conversation** (nouvelle entité)
   - id
   - tenant_id
   - created_at
   - updated_at

2. **ConversationParticipant** (nouvelle entité)
   - id
   - conversation_id (FK)
   - user_id (FK)
   - last_read_at
   - unread_count

3. **Message** (nouvelle entité)
   - id
   - conversation_id (FK)
   - author_id (FK)
   - content
   - created_at
   - updated_at
   - is_edited

4. **Mettre à jour Notification** (si nécessaire)
   - Ajouter un lien vers message/conversation

### 4.2 API Endpoints à Créer
```
# Conversations
GET    /api/conversations          - Liste des conversations de l'utilisateur
POST   /api/conversations          - Créer une nouvelle conversation
GET    /api/conversations/{id}     - Récupérer une conversation
PATCH  /api/conversations/{id}     - Mettre à jour une conversation (marquer comme lu)

# Messages
GET    /api/conversations/{id}/messages - Récupérer les messages d'une conversation
POST   /api/conversations/{id}/messages - Envoyer un nouveau message
PATCH  /api/messages/{id}               - Éditer un message
DELETE /api/messages/{id}               - Supprimer un message

# Notifications
GET    /api/notifications               - Liste des notifications
PATCH  /api/notifications/{id}/read     - Marquer une notification comme lue
POST   /api/notifications/read-all      - Marquer toutes comme lues
```

### 4.3 Temps Réel (Optionnel pour la V1)
Pour la V1, nous commencerons par du polling simple. Pour une V2:
- Utiliser **Mercure** (Symfony component) pour les notifications en temps réel
- Ou **WebSocket** avec Ratchet

### 4.4 Contrôleurs à Créer
1. `MessageController` - Gestion des messages et conversations
2. Mettre à jour `DashboardController` - Passer les notifications au template
3. Mettre à jour les contrôleurs existants (Product, Ticket, Stock) - Ajouter la gestion des commentaires

### 4.5 Templates à Créer/Modifier
1. **Nouveaux templates**:
   - `templates/message/index.html.twig` - Page principale de messagerie
   - `templates/message/_conversation_list.html.twig` - Liste des conversations
   - `templates/message/_chat_window.html.twig` - Fenêtre de chat
   - `templates/message/_message.html.twig` - Composant message individuel

2. **Templates à mettre à jour**:
   - `templates/base.html.twig` - Ajouter lien messagerie et améliorer notifications
   - `templates/ticket/show.html.twig` - Intégrer les commentaires enrichis
   - `templates/product/show.html.twig` - Ajouter section commentaires

### 4.6 Styles et JavaScript
1. **CSS**:
   - Étendre le Design System avec des classes pour la messagerie
   - Styles responsive
   - Animations pour les nouveaux messages

2. **JavaScript**:
   - Gestion de l'envoi des messages (AJAX)
   - Polling pour les nouveaux messages
   - Gestion des états de l'interface
   - Auto-scroll au dernier message

---

## 5. Tests Utilisateurs

### 5.1 Plan de Test
1. **Test de Fonctionnalité**:
   - Créer une conversation
   - Envoyer un message
   - Recevoir un message
   - Marquer comme lu
   - Filtrer les notifications

2. **Test d'Interface**:
   - Vérifier le responsive sur mobile/tablette/desktop
   - Tester la navigation au clavier
   - Vérifier l'accessibilité avec un outil (ex: axe DevTools)

3. **Test de Performance**:
   - Temps de chargement de la page de messagerie
   - Temps de réponse pour l'envoi d'un message
   - Comportement avec beaucoup de conversations/messages

### 5.2 Recueil des Retours
- Formulaire de feedback simple
- Entrevues avec 3-5 utilisateurs représentatifs
- Analyse des points de friction

---

## 6. Documentation

### 6.1 Documentation Technique
- **Modèle de données**: Explication des entités et relations
- **API**: Documentation complète des endpoints (déjà partiellement dans `DOCUMENTATION_API.md`)
- **Frontend**: Explication des composants et templates
- **Déploiement**: Étapes pour mettre en production

### 6.2 Documentation Utilisateur
- Guide étape par étape pour utiliser la messagerie
- FAQ sur les fonctionnalités
- Conseils de sécurité et confidentialité

---

## 7. Vérification Performances et Sécurité

### 7.1 Performances
- Pagination pour les conversations et messages
- Lazy loading pour l'historique des messages
- Cache pour les conversations fréquentes
- Optimisation des requêtes SQL

### 7.2 Sécurité
- Vérification des droits d'accès à chaque conversation/message
- Validation et nettoyage des contenus (éviter XSS)
- Limitation du taux de requêtes (rate limiting)
- Historique des modifications des messages
- Protection CSRF sur tous les formulaires

---

## 📅 Ordre d'Implémentation Suggéré

1. **Phase 1**: Créer les entités et les repositories
2. **Phase 2**: Créer les endpoints API
3. **Phase 3**: Créer les templates et l'interface
4. **Phase 4**: Intégrer avec le header et la sidebar
5. **Phase 5**: Ajouter les fonctionnalités de commentaires sur les éléments
6. **Phase 6**: Tests et corrections
7. **Phase 7**: Documentation

---

## 🔗 Liens Utiles
- `DESIGN_SYSTEM_GUIDE.md` - Charte graphique et composants
- `DOCUMENTATION_API.md` - Documentation API existante
- `src/Entity/` - Entités existantes
- `templates/` - Templates Twig
