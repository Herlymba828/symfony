<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\ConversationParticipant;
use App\Entity\ChatMessage;
use App\Repository\ConversationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/messages')]
class MessageController extends AbstractController
{
    #[Route('/', name: 'message_index', methods: ['GET'])]
    public function index(ConversationRepository $conversationRepository): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $conversations = $conversationRepository->findByUser($user);

        return $this->render('message/index.html.twig', [
            'conversations' => $conversations,
        ]);
    }

    #[Route('/conversation/{id}', name: 'conversation_show', methods: ['GET'])]
    public function showConversation(Conversation $conversation, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Mark as read for the current user
        foreach ($conversation->getParticipants() as $participant) {
            if ($participant->getUser() === $user) {
                $participant->markAsRead();
            }
        }
        $entityManager->flush();

        return $this->render('message/index.html.twig', [
            'conversations' => $entityManager->getRepository(Conversation::class)->findByUser($user),
            'currentConversation' => $conversation,
        ]);
    }

    #[Route('/conversation/{id}/send', name: 'message_send', methods: ['POST'])]
    public function sendMessage(Request $request, Conversation $conversation, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $content = $request->request->get('content', '');
        if (trim($content) !== '') {
            $chatMessage = new ChatMessage();
            $chatMessage->setConversation($conversation);
            $chatMessage->setAuthor($user);
            $chatMessage->setContent($content);

            $entityManager->persist($chatMessage);
            $conversation->addChatMessage($chatMessage);

            // Increment unread count for other participants
            foreach ($conversation->getParticipants() as $participant) {
                if ($participant->getUser() !== $user) {
                    $participant->incrementUnreadCount();
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Message envoyé avec succès');
        }

        return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
    }

    #[Route('/new', name: 'conversation_new', methods: ['GET', 'POST'])]
    public function newConversation(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $title = $request->request->get('title', '');
            $participantIds = $request->request->all('participants', []);

            $conversation = new Conversation();
            $conversation->setTenant($user->getTenant());
            $conversation->setTitle($title);

            // Add current user
            $currentParticipant = new ConversationParticipant();
            $currentParticipant->setConversation($conversation);
            $currentParticipant->setUser($user);
            $entityManager->persist($currentParticipant);

            // Add other participants
            $userRepository = $entityManager->getRepository(\App\Entity\User::class);
            foreach ($participantIds as $participantId) {
                $participantUser = $userRepository->find($participantId);
                if ($participantUser && $participantUser !== $user) {
                    $participant = new ConversationParticipant();
                    $participant->setConversation($conversation);
                    $participant->setUser($participantUser);
                    $entityManager->persist($participant);
                }
            }

            $entityManager->persist($conversation);
            $entityManager->flush();

            $this->addFlash('success', 'Conversation créée avec succès');
            return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
        }

        // Get users for the form
        $users = $entityManager->getRepository(\App\Entity\User::class)->findBy(['tenant' => $user->getTenant()]);

        return $this->render('message/new_conversation.html.twig', [
            'users' => $users,
        ]);
    }
}
