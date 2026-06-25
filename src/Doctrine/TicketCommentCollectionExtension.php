<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\TicketComment;
use App\Entity\User;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Filtre automatique appliqué aux collections TicketComment via API Platform.
 *
 * Règles appliquées (cohérentes avec TicketCommentVoter) :
 *  - ROLE_SUPPORT+ : voient tous les commentaires (publics ET internes)
 *  - ROLE_USER     : uniquement les commentaires publics (isInternal = false)
 *
 * L'isolation tenant est assurée par le join sur ticket → TicketCollectionExtension.
 * On ne re-filtre pas ici sur le tenant pour éviter la duplication de la logique.
 */
final class TicketCommentCollectionExtension implements QueryCollectionExtensionInterface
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
        if ($resourceClass !== TicketComment::class) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isActive()) {
            $queryBuilder->andWhere('1 = 0');
            return;
        }

        // Staff (ROLE_SUPPORT+) : accès complet aux commentaires internes et publics
        if ($this->security->isGranted('ROLE_SUPPORT')) {
            return;
        }

        // Utilisateurs standards : masquer les commentaires internes
        $rootAlias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere(sprintf('%s.isInternal = false', $rootAlias));
    }
}
