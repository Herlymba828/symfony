<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;

/**
 * Repository des utilisateurs.
 *
 * Implémente PasswordUpgraderInterface pour permettre à Symfony Security
 * de mettre à jour automatiquement les hashs de mots de passe lorsqu'un
 * algorithme plus sécurisé est configuré (rehashing transparent à la connexion).
 *
 * Implémente UserLoaderInterface pour permettre au JwtAuthenticator de
 * charger l'utilisateur par identifiant.
 *
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, UserLoaderInterface
{
    /**
     * @param ManagerRegistry $registry Registre Doctrine injecté automatiquement
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Met à jour le hash du mot de passe d'un utilisateur (rehashing automatique).
     *
     * Appelé par Symfony Security après une connexion réussie si l'algorithme
     * de hachage configuré a évolué (ex: migration bcrypt → argon2id).
     * Lance UnsupportedUserException si l'entité passée n'est pas un User.
     *
     * @param PasswordAuthenticatedUserInterface $user             Utilisateur dont le hash doit être mis à jour
     * @param string                             $newHashedPassword Nouveau hash calculé par Symfony
     * @throws UnsupportedUserException Si $user n'est pas une instance de User
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            // Seuls les User de cette application sont supportés
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        // Met à jour le hash et persiste immédiatement en base
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function loadUserByIdentifier(string $identifier): ?User
    {
        return $this->findOneBy(['email' => $identifier]);
    }

    /**
     * @return User[]
     */
    public function findManagersByTenant(?\App\Entity\Tenant $tenant): array
    {
        if ($tenant === null) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->andWhere('u.tenant = :tenant')
            ->andWhere('u.isActive = true')
            ->andWhere('u.roles LIKE :manager OR u.roles LIKE :admin')
            ->setParameter('tenant', $tenant)
            ->setParameter('manager', '%ROLE_MANAGER%')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return User[]
     */
    public function findRecentUsers(int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    
    public function getUserStatistics(): array
    {
        $total = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
            
        $active = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
            
        return [
            'total' => $total,
            'active' => $active
        ];
    }
}
