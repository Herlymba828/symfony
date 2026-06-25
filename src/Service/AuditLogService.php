<?php

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service de traçabilité des actions utilisateur (audit trail).
 *
 * Enregistre en base chaque action significative (création, modification,
 * suppression, connexion, déconnexion, export) avec le contexte HTTP associé
 * (adresse IP, User-Agent) et les données avant/après modification.
 *
 * @note Chaque appel à log() effectue un flush() immédiat — à optimiser
 *       en production en utilisant un flush groupé (ex: via kernel.terminate).
 */
class AuditLogService
{
    public function __construct(
        private EntityManagerInterface $entityManager, // Persistance des entrées d'audit
        private RequestStack $requestStack             // Accès à la requête HTTP courante
    ) {}

    /**
     * Enregistre une action générique dans le journal d'audit.
     *
     * Méthode centrale appelée par toutes les méthodes spécialisées (logCreate,
     * logUpdate, etc.). Enrichit automatiquement l'entrée avec l'IP et le
     * User-Agent si une requête HTTP est en cours.
     *
     * @param string      $action     Code de l'action (ex: AuditLog::ACTION_CREATE)
     * @param string      $entityType Nom court de l'entité concernée (ex: 'Product')
     * @param int|null    $entityId   Identifiant de l'entité (null pour les actions globales)
     * @param array|null  $changes    Données ou diff associées à l'action
     * @param User|null   $user       Utilisateur auteur de l'action (null = système/anonyme)
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $changes = null,
        ?User $user = null
    ): void {
        // Récupère la requête courante (peut être null en contexte CLI)
        $request = $this->requestStack->getCurrentRequest();
        
        $auditLog = new AuditLog();
        $auditLog->setAction($action);
        $auditLog->setEntityType($entityType);
        $auditLog->setEntityId($entityId);
        // Sérialise le tableau de changements en JSON pour stockage
        $auditLog->setChanges($changes ? json_encode($changes) : null);
        
        // Identifie l'auteur — "anonymous" si l'action est déclenchée par le système
        if ($user) {
            $auditLog->setUserId($user->getId() ?? 'anonymous');
            $auditLog->setUserEmail($user->getEmail() ?? 'anonymous');
        } else {
            $auditLog->setUserId('anonymous');
            $auditLog->setUserEmail('anonymous');
        }
        
        // Enrichit le log avec les métadonnées HTTP si disponibles
        if ($request) {
            $auditLog->setIpAddress($request->getClientIp() ?? 'unknown');
            $auditLog->setUserAgent($request->headers->get('User-Agent') ?? 'unknown');
        }
        
        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();
    }

    /**
     * Trace la création d'une entité.
     *
     * Capture un snapshot complet des données de l'entité au moment de la création.
     *
     * @param object    $entity L'entité nouvellement créée
     * @param User|null $user   Auteur de la création
     */
    public function logCreate(object $entity, ?User $user = null): void
    {
        $this->log(
            AuditLog::ACTION_CREATE,
            $this->getEntityClassName($entity),
            $this->getEntityId($entity),
            $this->extractEntityData($entity), // Snapshot initial de toutes les propriétés scalaires
            $user
        );
    }

    /**
     * Trace la modification d'une entité.
     *
     * Enregistre uniquement le diff (champs modifiés avec valeurs avant/après),
     * calculé par l'appelant (ex: ProductService::updateProduct).
     *
     * @param object    $entity  L'entité modifiée
     * @param array     $changes Diff des champs modifiés (format: ['field' => ['old' => x, 'new' => y]])
     * @param User|null $user    Auteur de la modification
     */
    public function logUpdate(object $entity, array $changes, ?User $user = null): void
    {
        $this->log(
            AuditLog::ACTION_UPDATE,
            $this->getEntityClassName($entity),
            $this->getEntityId($entity),
            $changes,
            $user
        );
    }

    /**
     * Trace la suppression d'une entité.
     *
     * Capture un snapshot des données avant suppression pour archivage.
     *
     * @param object    $entity L'entité sur le point d'être supprimée
     * @param User|null $user   Auteur de la suppression
     */
    public function logDelete(object $entity, ?User $user = null): void
    {
        $this->log(
            AuditLog::ACTION_DELETE,
            $this->getEntityClassName($entity),
            $this->getEntityId($entity),
            $this->extractEntityData($entity), // Snapshot final avant suppression
            $user
        );
    }

    /**
     * Trace une connexion utilisateur.
     *
     * @param User $user L'utilisateur qui s'est connecté
     */
    public function logLogin(User $user): void
    {
        $this->log(
            AuditLog::ACTION_LOGIN,
            'User',
            $user->getId(),
            ['email' => $user->getEmail()],
            $user
        );
    }

    /**
     * Trace une déconnexion utilisateur.
     *
     * @param User $user L'utilisateur qui s'est déconnecté
     */
    public function logLogout(User $user): void
    {
        $this->log(
            AuditLog::ACTION_LOGOUT,
            'User',
            $user->getId(),
            ['email' => $user->getEmail()],
            $user
        );
    }

    /**
     * Trace un export de données.
     *
     * @param string    $format Format exporté (ex: 'csv', 'json', 'pdf')
     * @param User|null $user   Auteur de l'export
     */
    public function logExport(string $format, ?User $user = null): void
    {
        $this->log(
            AuditLog::ACTION_EXPORT,
            'Product',
            null, // L'export concerne l'ensemble du catalogue, pas une entité précise
            ['format' => $format],
            $user
        );
    }

    /**
     * Récupère les entrées d'audit pour un type d'entité donné.
     *
     * Si $entityId est fourni, filtre sur l'entité spécifique.
     * Résultats triés du plus récent au plus ancien.
     *
     * @param string   $entityType Nom court du type d'entité (ex: 'Product')
     * @param int|null $entityId   ID de l'entité (null = tous les enregistrements du type)
     * @param int      $limit      Nombre maximum de résultats
     * @return AuditLog[]
     */
    public function getLogsForEntity(string $entityType, ?int $entityId = null, int $limit = 50): array
    {
        $qb = $this->entityManager->getRepository(AuditLog::class)
            ->createQueryBuilder('al')
            ->where('al.entityType = :entityType')
            ->setParameter('entityType', $entityType)
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit);
        
        // Filtre optionnel par ID d'entité
        if ($entityId) {
            $qb->andWhere('al.entityId = :entityId')
               ->setParameter('entityId', $entityId);
        }
        
        return $qb->getQuery()->getResult();
    }

    /**
     * Récupère l'historique des actions d'un utilisateur spécifique.
     *
     * @param string $userId Identifiant de l'utilisateur (stocké comme string en audit)
     * @param int    $limit  Nombre maximum de résultats (défaut : 100)
     * @return AuditLog[]
     */
    public function getLogsForUser(string $userId, int $limit = 100): array
    {
        return $this->entityManager->getRepository(AuditLog::class)
            ->createQueryBuilder('al')
            ->where('al.userId = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Extrait les propriétés scalaires d'une entité via Reflection.
     *
     * Ignore les propriétés null, les objets (relations) et les tableaux
     * pour ne garder que les valeurs sérialisables en JSON.
     *
     * @param object $entity L'entité à inspecter
     * @return array<string, scalar>
     */
    private function extractEntityData(object $entity): array
    {
        $data = [];
        $reflection = new \ReflectionClass($entity);
        
        foreach ($reflection->getProperties() as $property) {
            $property->setAccessible(true);
            $value = $property->getValue($entity);
            
            // Exclut null, objets (ex: relations Doctrine) et tableaux
            if ($value !== null && !is_object($value) && !is_array($value)) {
                $data[$property->getName()] = $value;
            }
        }
        
        return $data;
    }

    /**
     * Retourne le nom court de la classe d'une entité (sans namespace).
     *
     * Ex: App\Entity\Product → 'Product'
     *
     * @param object $entity L'entité dont on veut le nom de classe
     * @return string Nom court de la classe
     */
    private function getEntityClassName(object $entity): string
    {
        return (new \ReflectionClass($entity))->getShortName();
    }

    /**
     * Récupère l'identifiant d'une entité via sa méthode getId().
     *
     * Retourne null si l'entité ne possède pas de méthode getId()
     * (cas des entités sans identifiant numérique simple).
     *
     * @param object $entity L'entité dont on veut l'ID
     * @return int|null L'ID ou null si indisponible
     */
    private function getEntityId(object $entity): ?int
    {
        $reflection = new \ReflectionClass($entity);
        
        // Vérifie l'existence de getId() avant de l'appeler
        if ($reflection->hasMethod('getId')) {
            return $entity->getId();
        }
        
        return null;
    }
}
