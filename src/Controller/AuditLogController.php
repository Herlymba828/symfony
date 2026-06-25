<?php

namespace App\Controller;

use App\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur d'affichage du journal d'audit.
 *
 * Propose plusieurs vues des entrées AuditLog : liste pagée avec filtres,
 * détail d'une entrée, historique par type d'entité et historique par utilisateur.
 *
 * Accès restreint aux managers et admins : les logs d'audit contiennent des
 * informations sensibles (IP, actions utilisateurs, diffs de données).
 */
#[IsGranted('ROLE_MANAGER')]
class AuditLogController extends AbstractController
{
    /**
     * @param AuditLogRepository $auditLogRepository Accès aux entrées d'audit
     */
    public function __construct(
        private AuditLogRepository $auditLogRepository
    ) {}

    /**
     * Liste pagée des entrées d'audit avec filtres optionnels.
     *
     * Filtres disponibles via query params :
     *   - ?action=create|update|delete|login|logout|export
     *   - ?user_id=<userId>
     *   - ?page=N (défaut : 1, 50 résultats par page)
     *
     * @param Request $request Requête GET avec filtres optionnels
     * @return Response Rendu de audit_log/index.html.twig
     */
    #[Route('/audit-logs', name: 'audit_log_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        // max(1, ...) évite les pages négatives ou nulles
        $page   = max(1, $request->query->getInt('page', 1));
        $limit  = 50;
        $action = $request->query->get('action');
        $userId = $request->query->get('user_id');

        $logs         = $this->getFilteredLogs($action, $userId, $page, $limit);
        $actionCounts = $this->auditLogRepository->countByAction();

        return $this->render('audit_log/index.html.twig', [
            'logs'            => $logs,
            'action_counts'   => $actionCounts,
            'current_action'  => $action,
            'current_user_id' => $userId,
            'page'            => $page,
        ]);
    }

    /**
     * Affiche le détail d'une entrée d'audit.
     *
     * Désialise le champ changes (JSON) en tableau PHP pour l'affichage dans le template.
     *
     * @param int $id Identifiant de l'entrée d'audit
     * @return Response Rendu de audit_log/show.html.twig
     * @throws NotFoundHttpException Si l'entrée n'existe pas
     */
    #[Route('/audit-logs/{id}', name: 'audit_log_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        $log = $this->auditLogRepository->find($id);

        if (!$log) {
            throw $this->createNotFoundException('Log non trouvé');
        }

        // Désérialise le JSON des changements pour un affichage lisible dans le template
        $changes = $log->getChanges() ? json_decode($log->getChanges(), true) : null;

        return $this->render('audit_log/show.html.twig', [
            'log'     => $log,
            'changes' => $changes,
        ]);
    }

    /**
     * Affiche l'historique d'audit d'une entité spécifique.
     *
     * Exemple : /audit-logs/entity/Product/42 retourne tous les logs
     * concernant le produit d'ID 42, triés du plus récent.
     *
     * @param string $type Nom court du type d'entité (ex: 'Product', 'User')
     * @param int    $id   Identifiant de l'entité
     * @return Response Rendu de audit_log/entity.html.twig
     */
    #[Route('/audit-logs/entity/{type}/{id}', name: 'audit_log_entity', methods: ['GET'])]
    public function forEntity(string $type, int $id): Response
    {
        // Limité à 100 entrées pour éviter les pages trop lourdes
        $logs = $this->auditLogRepository->findBy(
            ['entityType' => $type, 'entityId' => $id],
            ['createdAt'  => 'DESC'],
            100
        );

        return $this->render('audit_log/entity.html.twig', [
            'logs'        => $logs,
            'entity_type' => $type,
            'entity_id'   => $id,
        ]);
    }

    /**
     * Affiche l'historique des actions d'un utilisateur spécifique.
     *
     * L'ID utilisateur est stocké comme string dans les logs (compatibilité
     * avec les actions système où userId = 'anonymous').
     *
     * @param string $id Identifiant de l'utilisateur (string pour cohérence avec AuditLog)
     * @return Response Rendu de audit_log/user.html.twig
     */
    #[Route('/audit-logs/user/{id}', name: 'audit_log_user', methods: ['GET'])]
    public function forUser(string $id): Response
    {
        $logs = $this->auditLogRepository->findByUser($id, 100);

        return $this->render('audit_log/user.html.twig', [
            'logs'    => $logs,
            'user_id' => $id,
        ]);
    }

    /**
     * Construit et exécute une requête filtrée et pagée sur les logs d'audit.
     *
     * Chaque filtre est optionnel (null = pas de restriction sur ce critère).
     * La pagination utilise setFirstResult() / setMaxResults() de Doctrine.
     *
     * @param string|null $action Filtre sur le type d'action (ex: 'create')
     * @param string|null $userId Filtre sur l'auteur (userId stocké comme string)
     * @param int         $page   Numéro de page (1-based)
     * @param int         $limit  Taille de page
     * @return AuditLog[]
     */
    private function getFilteredLogs(?string $action, ?string $userId, int $page, int $limit): array
    {
        $qb = $this->auditLogRepository->createQueryBuilder('al');

        // Application des filtres uniquement s'ils sont renseignés
        if ($action) {
            $qb->andWhere('al.action = :action')
               ->setParameter('action', $action);
        }

        if ($userId) {
            $qb->andWhere('al.userId = :userId')
               ->setParameter('userId', $userId);
        }

        // Tri décroissant + pagination offset/limit
        $qb->orderBy('al.createdAt', 'DESC')
           ->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }
}
