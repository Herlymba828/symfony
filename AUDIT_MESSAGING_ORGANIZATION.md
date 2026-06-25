# Audit & Réorganisation - Structure de Messagerie

## 1. Contexte Actuel

### 1.1 Arborescence des fichiers
```
src/
├── Message/                    # Symfony Messenger (Événements/Commandes)
│   ├── AuditLogMessage.php
│   ├── CheckSlaDeadlinesMessage.php
│   ├── EmailNotificationMessage.php
│   ├── EscalateTicketMessage.php
│   ├── SlaBreachMessage.php
│   ├── TicketAssignedMessage.php
│   ├── TicketAttachmentUploadedMessage.php
│   ├── TicketClosedMessage.php
│   ├── TicketCommentAddedMessage.php
│   ├── TicketCreatedMessage.php
│   ├── TicketPriorityChangedMessage.php
│   ├── TicketReassignedMessage.php
│   ├── TicketRejectedMessage.php
│   ├── TicketReopenedMessage.php
│   ├── TicketResolvedMessage.php
│   └── TicketStatusChangedMessage.php
├── MessageHandler/             # Symfony Messenger Handlers
│   ├── TicketAttachmentUploadedHandler.php
│   ├── TicketClosedHandler.php
│   ├── TicketCommentAddedHandler.php
│   ├── TicketNotificationHandler.php
│   └── TicketRejectedHandler.php
└── Entity/
    └── Message.php             # Entité Chat (Notre nouvelle feature)
```

### 1.2 Problèmes Identifiés

| Problème | Description | Impact |
|----------|-------------|--------|
| **Ambiguïté de nommage** | Le terme "Message" est utilisé à la fois pour: <br>1. Les événements/commandes Symfony Messenger (`App\Message`)<br>2. Notre entité de chat/messagerie (`App\Entity\Message`) | Confusion pour les développeurs, risque d'erreurs d'import |
| **Chevauchement conceptuel** | Deux concepts différents partagent le même nom | Difficulte à communiquer sur le code |

---

## 2. Propositions de Réorganisation

### 2.1 Option 1 (Recommandée et Implémentée) : Renommer l'entité chat
- **Renommé** `App\Entity\Message` → `App\Entity\ChatMessage`
- **Gardé** `App\Message` et `App\MessageHandler` pour Symfony Messenger

**Avantages**:
- Respecte les conventions Symfony Messenger (le namespace `Message` est standard)
- Clarifie que `ChatMessage` est spécifiquement un message de chat
- Maintient la compatibilité avec le reste du code

**Implémentation**:
✅ Entité `ChatMessage` créée
✅ Repository `ChatMessageRepository` créé
✅ `Conversation` entity mise à jour avec `chatMessages`
✅ `MessageController` mis à jour
✅ Templates mis à jour
✅ Anciens fichiers supprimés

### 2.2 Option 2 : Renommer le namespace Messenger
- **Non implémentée** - Nous avons choisi l'option 1

**Avantages**:
- Garde notre nom d'entité simple
- Clarifie le rôle des classes Messenger

**Inconvénients**:
- Dévie des conventions Symfony standard
- Nécessite plus de modifications

---

## 3. Plan d'Implémentation (Option 1 Recommandée - ✅ Terminée)

### Étape 1 : Renommer l'entité ✅
1. ✅ Renommé `src/Entity/Message.php` → `src/Entity/ChatMessage.php`
2. ✅ Mise à jour du namespace et du nom de la classe
3. ✅ Mise à jour des relations dans `Conversation.php`

### Étape 2 : Mettre à jour les références ✅
1. ✅ Mise à jour de `MessageController.php`
2. ✅ Mise à jour de `ConversationRepository.php`
3. ✅ Mise à jour de tous les templates Twig
4. ✅ Création de la migration

### Étape 3 : Vérifier la compatibilité ⏳
- Tester toutes les fonctionnalités
- Vérifier les imports
- S'assurer qu'il n'y a pas de régression

---

## 4. Conventions Finales Proposées

| Dossier | Rôle | Conventions |
|---------|------|-------------|
| `src/Message/` | **Événements/Commandes Symfony Messenger** | Nom des classes se terminant par `Message` (ex: `TicketCreatedMessage`) |
| `src/MessageHandler/` | **Handlers Symfony Messenger** | Nom des classes se terminant par `Handler` (ex: `TicketCreatedHandler`) |
| `src/Entity/` | **Entités Doctrine** | Nom des classes clairs, pas de suffixe générique (ex: `ChatMessage`, `Conversation`, `Ticket`) |
