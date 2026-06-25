<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Security\UserVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur de gestion des utilisateurs.
 *
 * Accessible uniquement aux administrateurs (ROLE_ADMIN).
 * Gère le CRUD complet des utilisateurs : liste, création, édition, suppression.
 *
 * Fonctionnalités :
 *   - Lister tous les utilisateurs avec pagination/filtrage
 *   - Créer un nouvel utilisateur
 *   - Modifier profil utilisateur (email, rôles)
 *   - Réinitialiser mot de passe
 *   - Supprimer un utilisateur
 *   - Assignation dynamique de rôles
 */
#[Route('/users', name: 'user_')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /**
     * Liste tous les utilisateurs.
     *
     * @param Request $request Objet requête pour récupérer les paramètres de recherche
     * @return Response Page avec liste des utilisateurs
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $request->query->get('search', '');
        $roleFilter = $request->query->get('role', '');
        
        // Récupérer tous les utilisateurs
        $query = $this->userRepository->createQueryBuilder('u');
        
        // Filtre par recherche (email ou identifiant)
        if ($search) {
            $query->where('u.email LIKE :search')
                  ->setParameter('search', "%{$search}%");
        }
        
        // Filtre par rôle
        if ($roleFilter) {
            $query->andWhere('u.roles LIKE :role')
                  ->setParameter('role', "%{$roleFilter}%");
        }
        
        $users = $query->orderBy('u.id', 'DESC')
                       ->getQuery()
                       ->getResult();

        return $this->render('user/index.html.twig', [
            'users' => $users,
            'search' => $search,
            'role_filter' => $roleFilter,
            'total_users' => count($users),
        ]);
    }

    /**
     * Affiche les détails d'un utilisateur.
     *
     * @param User $user Utilisateur à afficher
     * @return Response Page de détail utilisateur
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }

    /**
     * Crée un nouvel utilisateur.
     *
     * @param Request $request Objet requête pour traiter le formulaire
     * @return Response|RedirectResponse Formulaire ou redirection après création
     */
    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response|RedirectResponse
    {
        $user = new User();
        $form = $this->createForm(UserType::class, $user, [
            'is_new' => true, // Indique au formulaire que c'est une création
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hacher le mot de passe
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
                $user->setPassword($hashedPassword);
            }

            // Assurer que ROLE_USER est présent
            $roles = $user->getRoles();
            if (!in_array('ROLE_USER', $roles)) {
                $roles[] = 'ROLE_USER';
                $user->setRoles($roles);
            }

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $this->addFlash('success', sprintf('Utilisateur %s créé avec succès.', $user->getEmail()));
            return $this->redirectToRoute('user_index');
        }

        return $this->render('user/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Modifie un utilisateur existant.
     *
     * @param User    $user    Utilisateur à modifier
     * @param Request $request Objet requête pour traiter le formulaire
     * @return Response|RedirectResponse Formulaire ou redirection après modification
     */
    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(User $user, Request $request): Response|RedirectResponse
    {
        $this->denyAccessUnlessGranted(UserVoter::EDIT, $user, 'Accès refusé : vous ne pouvez pas modifier cet utilisateur.');

        $form = $this->createForm(UserType::class, $user, [
            'is_new' => false, // Indique au formulaire que c'est une édition
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hacher le mot de passe s'il a été modifié
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
                $user->setPassword($hashedPassword);
            }

            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Utilisateur %s modifié avec succès.', $user->getEmail()));
            return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
        }

        return $this->render('user/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Supprime un utilisateur.
     *
     * Protection contre la suppression du compte admin courant.
     *
     * @param User    $user    Utilisateur à supprimer
     * @param Request $request Objet requête pour vérification CSRF
     * @return RedirectResponse Redirection vers liste après suppression
     */
    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(User $user, Request $request): RedirectResponse
    {
        $this->denyAccessUnlessGranted(UserVoter::DELETE, $user, 'Accès refusé : vous ne pouvez pas supprimer cet utilisateur.');

        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('delete-' . $user->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('user_index');
        }

        // Prévention de suppression du compte courant
        if ($this->getUser() === $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
        }

        // Prévention de suppression si c'est le dernier admin
        $admins = $this->userRepository->findByRole('ROLE_ADMIN');
        if (count($admins) === 1 && in_array('ROLE_ADMIN', $user->getRoles())) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer le dernier administrateur.');
            return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
        }

        $email = $user->getEmail();
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Utilisateur %s supprimé avec succès.', $email));
        return $this->redirectToRoute('user_index');
    }

    /**
     * Réinitialise le mot de passe d'un utilisateur (génère un temporaire).
     *
     * @param User    $user    Utilisateur dont le mot de passe est réinitialisé
     * @param Request $request Objet requête
     * @return RedirectResponse Redirection après réinitialisation
     */
    #[Route('/{id}/reset-password', name: 'reset_password', methods: ['POST'])]
    public function resetPassword(User $user, Request $request): RedirectResponse
    {
        $this->denyAccessUnlessGranted(UserVoter::EDIT, $user, 'Accès refusé : vous ne pouvez pas réinitialiser le mot de passe de cet utilisateur.');

        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('reset-' . $user->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
        }

        // Générer un mot de passe temporaire
        $temporaryPassword = bin2hex(random_bytes(8)); // 16 caractères
        $hashedPassword = $this->passwordHasher->hashPassword($user, $temporaryPassword);
        $user->setPassword($hashedPassword);

        $this->entityManager->flush();

        $this->addFlash('success', sprintf(
            'Mot de passe de %s réinitialisé. Nouveau mot de passe temporaire : %s',
            $user->getEmail(),
            $temporaryPassword
        ));

        return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
    }
}
