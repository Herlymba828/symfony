<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Service de gestion des notifications utilisateur en session.
 *
 * Stocke les notifications dans la session HTTP sous la clé 'notifications'.
 * Chaque notification est également publiée comme flash message Symfony pour
 * assurer la compatibilité avec les templates Twig existants.
 *
 * Capacité maximale : 20 notifications (les plus anciennes sont supprimées en premier).
 * Types disponibles : 'info', 'success', 'warning', 'error'.
 */
class NotificationService
{
    private SessionInterface $session;

    /**
     * @param RequestStack $requestStack Fournit l'accès à la session HTTP courante
     */
    public function __construct(RequestStack $requestStack)
    {
        // Résout la session depuis le RequestStack (compatible Symfony 5.3+)
        $this->session = $requestStack->getSession();
    }

    /**
     * Ajoute une notification persistante en session et un flash message.
     *
     * La notification est stockée avec un ID unique, un timestamp et un
     * statut de lecture initial à false. Si le plafond de 20 est atteint,
     * les plus anciennes sont supprimées.
     *
     * @param string $title   Titre court affiché dans l'en-tête de la notification
     * @param string $message Corps du message de notification
     * @param string $type    Type visuel : 'info' | 'success' | 'warning' | 'error' (défaut : 'info')
     */
    public function addNotification(string $title, string $message, string $type = 'info'): void
    {
        $notifications = $this->getNotifications();
        
        // Construit la structure complète de la notification
        $notification = [
            'id'        => uniqid(),    // Identifiant unique pour le suivi lecture/suppression
            'title'     => $title,
            'message'   => $message,
            'type'      => $type,
            'timestamp' => time(),      // Timestamp Unix pour tri chronologique
            'read'      => false        // Non lue par défaut
        ];
        
        $notifications[] = $notification;
        
        // Limite le tampon à 20 notifications — conserve les plus récentes
        if (count($notifications) > 20) {
            $notifications = array_slice($notifications, -20);
        }
        
        $this->session->set('notifications', $notifications);
        
        // Double publication comme flash Symfony pour compatibilité avec base.html.twig
        $this->session->getFlashBag()->add($type, $message);
    }

    /**
     * Retourne toutes les notifications stockées en session.
     *
     * @return array<int, array{id: string, title: string, message: string, type: string, timestamp: int, read: bool}>
     */
    public function getNotifications(): array
    {
        return $this->session->get('notifications', []);
    }

    /**
     * Retourne uniquement les notifications non lues.
     *
     * @return array Les notifications avec read === false
     */
    public function getUnreadNotifications(): array
    {
        $notifications = $this->getNotifications();
        
        return array_filter($notifications, fn($n) => !$n['read']);
    }

    /**
     * Marque une notification spécifique comme lue.
     *
     * Parcourt le tableau par référence pour modifier l'entrée en place,
     * puis sauvegarde l'état mis à jour en session.
     *
     * @param string $notificationId L'identifiant unique de la notification à marquer
     */
    public function markAsRead(string $notificationId): void
    {
        $notifications = $this->getNotifications();
        
        // Parcours par référence pour modifier l'élément directement dans le tableau
        foreach ($notifications as &$notification) {
            if ($notification['id'] === $notificationId) {
                $notification['read'] = true;
                break; // Arrêt dès la première correspondance trouvée
            }
        }
        
        $this->session->set('notifications', $notifications);
    }

    /**
     * Marque toutes les notifications comme lues en une seule opération.
     */
    public function markAllAsRead(): void
    {
        $notifications = $this->getNotifications();
        
        foreach ($notifications as &$notification) {
            $notification['read'] = true;
        }
        
        $this->session->set('notifications', $notifications);
    }

    /**
     * Supprime une notification spécifique de la session.
     *
     * @param string $notificationId L'identifiant unique de la notification à supprimer
     */
    public function removeNotification(string $notificationId): void
    {
        $notifications = $this->getNotifications();
        
        // Filtre en excluant la notification ciblée
        $notifications = array_filter($notifications, fn($n) => $n['id'] !== $notificationId);
        
        $this->session->set('notifications', $notifications);
    }

    /**
     * Vide entièrement le tableau de notifications de la session.
     */
    public function clearAll(): void
    {
        $this->session->remove('notifications');
    }

    /**
     * Retourne le nombre de notifications non lues.
     *
     * Utilisé typiquement pour afficher un badge de compteur dans la navbar.
     *
     * @return int Nombre de notifications non lues
     */
    public function getUnreadCount(): int
    {
        return count($this->getUnreadNotifications());
    }

    /**
     * Filtre les notifications par type.
     *
     * @param string $type Type à filtrer : 'info' | 'success' | 'warning' | 'error'
     * @return array Les notifications correspondant au type demandé
     */
    public function getNotificationsByType(string $type): array
    {
        $notifications = $this->getNotifications();
        
        return array_filter($notifications, fn($n) => $n['type'] === $type);
    }

    /**
     * Raccourci pour ajouter une notification de succès (type 'success').
     *
     * @param string $title   Titre de la notification
     * @param string $message Corps du message
     */
    public function success(string $title, string $message): void
    {
        $this->addNotification($title, $message, 'success');
    }

    /**
     * Raccourci pour ajouter une notification d'erreur (type 'error').
     *
     * @param string $title   Titre de la notification
     * @param string $message Corps du message
     */
    public function error(string $title, string $message): void
    {
        $this->addNotification($title, $message, 'error');
    }

    /**
     * Raccourci pour ajouter une notification d'avertissement (type 'warning').
     *
     * @param string $title   Titre de la notification
     * @param string $message Corps du message
     */
    public function warning(string $title, string $message): void
    {
        $this->addNotification($title, $message, 'warning');
    }

    /**
     * Raccourci pour ajouter une notification d'information (type 'info').
     *
     * @param string $title   Titre de la notification
     * @param string $message Corps du message
     */
    public function info(string $title, string $message): void
    {
        $this->addNotification($title, $message, 'info');
    }
}