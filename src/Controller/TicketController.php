<?php

namespace App\Controller;

use App\Domain\Ticket\TicketReferenceGenerator;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Form\TicketType;
use App\Repository\TicketRepository;
use App\Security\TicketVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tickets')]
#[IsGranted('ROLE_USER')]
class TicketController extends AbstractController
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private EntityManagerInterface $entityManager,
        private TicketReferenceGenerator $referenceGenerator,
        private Security $security,
    ) {
    }

    #[Route('', name: 'ticket_index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Détermine si l'utilisateur est staff (ROLE_SUPPORT+) pour le filtre
        $isStaff = $this->security->isGranted('ROLE_SUPPORT');

        // Charge uniquement les tickets visibles selon le rôle et le tenant
        $tickets = $this->ticketRepository->findVisibleForUser($user, $isStaff);

        return $this->render('ticket/index.html.twig', [
            'tickets' => $tickets,
        ]);
    }

    #[Route('/new', name: 'ticket_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        // Vérifie que l'utilisateur a le droit de créer un ticket.
        $this->denyAccessUnlessGranted(TicketVoter::CREATE, Ticket::class, 'Vous devez être rattaché à un tenant pour créer un ticket.');

        $ticket = new Ticket();
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $tenant = $user->getTenant();
            if ($tenant === null) {
                throw $this->createAccessDeniedException('Tenant requis.');
            }

            $ticket->setReporter($user);
            $ticket->setTenant($tenant);
            $ticket->setReference($this->referenceGenerator->generate($tenant));
            $ticket->setStatus(TicketStatus::OPEN);
            $ticket->setCreatedAt(new \DateTimeImmutable());
            $ticket->setUpdatedAt(new \DateTimeImmutable());

            $this->ticketRepository->save($ticket, true);

            $this->addFlash('success', 'Ticket créé avec succès.');
            return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'ticket_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Ticket $ticket): Response
    {
        // Vérifie l'accès en lecture sur le ticket avant de l'afficher.
        $this->denyAccessUnlessGranted(TicketVoter::VIEW, $ticket, 'Accès refusé : vous ne pouvez pas consulter ce ticket.');

        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
        ]);
    }

    #[Route('/{id}/edit', name: 'ticket_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Ticket $ticket): Response
    {
        // Vérifie que l'utilisateur peut modifier ce ticket.
        $this->denyAccessUnlessGranted(TicketVoter::EDIT, $ticket, 'Accès refusé : vous ne pouvez pas modifier ce ticket.');

        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket->setUpdatedAt(new \DateTimeImmutable());
            $this->ticketRepository->save($ticket, true);
            $this->addFlash('success', 'Ticket mis à jour avec succès.');
            return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/edit.html.twig', [
            'ticket' => $ticket,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete', name: 'ticket_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Ticket $ticket): Response
    {
        // Vérifie que l'utilisateur a le droit de supprimer ce ticket.
        $this->denyAccessUnlessGranted(TicketVoter::DELETE, $ticket, 'Accès refusé : seuls les managers et admins peuvent supprimer un ticket.');

        if (!$this->isCsrfTokenValid('delete_ticket' . $ticket->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
        }

        $this->ticketRepository->remove($ticket, true);
        $this->addFlash('success', 'Ticket supprimé.');

        return $this->redirectToRoute('ticket_index');
    }
}
