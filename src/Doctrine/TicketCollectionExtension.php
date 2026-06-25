<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Filtre automatique appliqué à toutes les collections Ticket via API Platform.
 *
 * Garantit l'isolation multi-tenant ET les règles de visibilité par rôle,
 * cohérentes avec le TicketVoter.
 *
 * Règles appliquées :
 *  - Toujours : isolation au tenant de l'utilisateur (sauf super-admin sans tenant)
 *  - ROLE_MANAGER / ROLE_ADMIN  : tous les tickets du tenant
 *  - ROLE_AGENT                 : tickets assignés + reporter + status OPEN du tenant
 *  - ROLE_SUPPORT               : idem ROLE_AGENT
 *  - ROLE_USER                  : uniquement reporter ou assigné
 */
final class TicketCollectionExtension implements QueryCollectionExtensionInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        if ($resourceClass !== Ticket::class) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isActive()) {
            // Pas d'utilisateur authentifié ou inactif : aucun résultat
            $queryBuilder->andWhere('1 = 0');
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];

        // --- Isolation multi-tenant -------------------------------------------
        // Super-admin sans tenant : accès global (pas de filtre tenant)
        if ($user->getTenant() !== null) {
            $queryBuilder
                ->andWhere(sprintf('%s.tenant = :currentTenant', $rootAlias))
                ->setParameter('currentTenant', $user->getTenant());
        }

        // --- Filtre par rôle ---------------------------------------------------
        // ROLE_MANAGER / ROLE_ADMIN : voient tous les tickets du tenant
        if ($this->security->isGranted('ROLE_MANAGER')) {
            return;
        }

        // ROLE_AGENT / ROLE_SUPPORT : tickets du tenant où ils sont
        // impliqués (assigné, reporter) ou tickets OPEN non encore assignés
        if ($this->security->isGranted('ROLE_SUPPORT')) {
            $queryBuilder
                ->andWhere(sprintf(
                    '%s.assignee = :currentUser OR %s.reporter = :currentUser OR %s.status = :openStatus',
                    $rootAlias,
                    $rootAlias,
                    $rootAlias,
                ))
                ->setParameter('currentUser', $user)
                ->setParameter('openStatus', TicketStatus::OPEN);

            return;
        }

        // ROLE_USER standard : uniquement reporter ou assigné
        $queryBuilder
            ->andWhere(sprintf(
                '%s.reporter = :currentUser OR %s.assignee = :currentUser',
                $rootAlias,
                $rootAlias,
            ))
            ->setParameter('currentUser', $user);
    }
}
