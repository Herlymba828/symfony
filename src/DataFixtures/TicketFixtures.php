<?php

namespace App\DataFixtures;

use App\Entity\Sla;
use App\Entity\Tenant;
use App\Entity\Ticket;
use App\Entity\TicketCategory;
use App\Entity\TicketTag;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TicketFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $tenant = new Tenant();
        $tenant->setName('Symphony Corp');
        $tenant->setSlug('symphony-corp');
        $manager->persist($tenant);

        $slas = [];
        foreach (TicketPriority::cases() as $priority) {
            $sla = new Sla();
            $sla->setTenant($tenant);
            $sla->setName('SLA ' . $priority->value);
            $sla->setPriority($priority);
            $sla->setResponseTimeMinutes(match ($priority) {
                TicketPriority::LOW => 480,
                TicketPriority::MEDIUM => 240,
                TicketPriority::HIGH => 60,
                TicketPriority::CRITICAL => 15,
            });
            $sla->setResolutionTimeMinutes(match ($priority) {
                TicketPriority::LOW => 7200,
                TicketPriority::MEDIUM => 2880,
                TicketPriority::HIGH => 480,
                TicketPriority::CRITICAL => 240,
            });
            $sla->setEscalationEmail('manager@symphony.com');
            $manager->persist($sla);
            $slas[$priority->value] = $sla;
        }

        $category = new TicketCategory();
        $category->setTenant($tenant);
        $category->setName('Support IT');
        $category->setSlug('support-it');
        $category->setDescription('Incidents et demandes informatiques');
        $category->setDefaultSla($slas[TicketPriority::MEDIUM->value]);
        $manager->persist($category);

        $tag = new TicketTag();
        $tag->setTenant($tenant);
        $tag->setName('urgent');
        $tag->setColor('#EF4444');
        $manager->persist($tag);

        $admin = $this->ensureUser($manager, 'admin@symphony.com', 'admin123', ['ROLE_ADMIN'], $tenant, 'Admin', 'System');
        $managerUser = $this->ensureUser($manager, 'manager@symphony.com', 'manager123', ['ROLE_MANAGER'], $tenant, 'Marie', 'Manager');
        $agent = $this->ensureUser($manager, 'agent@symphony.com', 'agent123', ['ROLE_AGENT'], $tenant, 'Jean', 'Agent');
        $user = $this->ensureUser($manager, 'user@symphony.com', 'user123', ['ROLE_USER'], $tenant, 'Paul', 'User');

        $now = new \DateTimeImmutable();
        $ticket = new Ticket();
        $ticket->setTenant($tenant);
        $ticket->setReference('TKT-' . $now->format('Y') . '-00001');
        $ticket->setTitle('Impossible de se connecter au VPN');
        $ticket->setDescription('Depuis ce matin, la connexion VPN échoue avec une erreur timeout.');
        $ticket->setStatus(TicketStatus::OPEN);
        $ticket->setPriority(TicketPriority::HIGH);
        $ticket->setReporter($user);
        $ticket->setCategory($category);
        $ticket->setSla($slas[TicketPriority::HIGH->value]);
        $ticket->setDueAt($now->modify('+8 hours'));
        $ticket->setCreatedAt($now);
        $ticket->setUpdatedAt($now);
        $ticket->addTag($tag);
        $manager->persist($ticket);

        $assigned = new Ticket();
        $assigned->setTenant($tenant);
        $assigned->setReference('TKT-' . $now->format('Y') . '-00002');
        $assigned->setTitle('Demande de nouveau matériel');
        $assigned->setDescription('Besoin d un second écran pour le poste 42.');
        $assigned->setStatus(TicketStatus::ASSIGNED);
        $assigned->setPriority(TicketPriority::MEDIUM);
        $assigned->setReporter($user);
        $assigned->setAssignee($agent);
        $assigned->setCategory($category);
        $assigned->setSla($slas[TicketPriority::MEDIUM->value]);
        $assigned->setDueAt($now->modify('+2 days'));
        $assigned->setCreatedAt($now->modify('-1 day'));
        $assigned->setUpdatedAt($now);
        $manager->persist($assigned);

        $manager->flush();
    }

    /** @param list<string> $roles */
    private function ensureUser(
        ObjectManager $manager,
        string $email,
        string $plainPassword,
        array $roles,
        Tenant $tenant,
        string $firstName,
        string $lastName,
    ): User {
        $repo = $manager->getRepository(User::class);
        $existing = $repo->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            $existing->setTenant($tenant);
            $existing->setFirstName($firstName);
            $existing->setLastName($lastName);
            $existing->setRoles($roles);
            $existing->setIsActive(true);

            return $existing;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setRoles($roles);
        $user->setTenant($tenant);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $manager->persist($user);

        return $user;
    }
}
