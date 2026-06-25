<?php

namespace App\Security;

use App\Entity\TicketAttachment;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources TicketAttachment.
 *
 * Attributs supportés :
 *   - VIEW     : télécharger / lire une pièce jointe
 *   - UPLOAD   : ajouter une pièce jointe à un ticket
 *   - DELETE   : supprimer une pièce jointe
 *
 * Les permissions héritent de l'accès au ticket parent via le TicketVoter :
 *  - Pas d'accès au ticket → pas d'accès à ses pièces jointes.
 *
 * Matrice des permissions :
 * ┌──────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW     │ own*   │ tenant  │ all   │ all     │ all       │
 * │ UPLOAD   │ own*   │ tenant  │ all   │ all     │ all       │
 * │ DELETE   │ own    │ own     │ own   │ ✓       │ ✓         │
 * └──────────┴────────┴─────────┴───────┴─────────┴───────────┘
 *  * own = uniquement sur les tickets dont l'utilisateur est reporter/assigné
 */
class TicketAttachmentVoter extends Voter
{
    public const VIEW   = 'VIEW';
    public const UPLOAD = 'UPLOAD';
    public const DELETE = 'DELETE';

    private const SUPPORTED_ATTRIBUTES = [self::VIEW, self::UPLOAD, self::DELETE];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::SUPPORTED_ATTRIBUTES, true)
            && $subject instanceof TicketAttachment;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if (!$user->isActive()) {
            return false;
        }

        /** @var TicketAttachment $attachment */
        $attachment = $subject;

        return match ($attribute) {
            self::VIEW   => $this->canView($attachment),
            self::UPLOAD => $this->canUpload($attachment),
            self::DELETE => $this->canDelete($attachment, $user),
            default      => false,
        };
    }

    // -------------------------------------------------------------------------
    // Règles métier
    // -------------------------------------------------------------------------

    /**
     * Téléchargement d'une pièce jointe :
     *   Accordé si l'utilisateur peut voir le ticket parent.
     *   La vérification tenant + propriétaire est déléguée au TicketVoter.
     */
    private function canView(TicketAttachment $attachment): bool
    {
        $ticket = $attachment->getTicket();
        if ($ticket === null) {
            return false;
        }

        return $this->authChecker->isGranted(TicketVoter::VIEW, $ticket);
    }

    /**
     * Upload d'une pièce jointe :
     *   Accordé si l'utilisateur peut modifier le ticket parent.
     *   Empêche d'attacher des fichiers à un ticket terminal ou non autorisé.
     */
    private function canUpload(TicketAttachment $attachment): bool
    {
        $ticket = $attachment->getTicket();
        if ($ticket === null) {
            return false;
        }

        return $this->authChecker->isGranted(TicketVoter::EDIT, $ticket);
    }

    /**
     * Suppression d'une pièce jointe :
     *  - ROLE_MANAGER / ROLE_ADMIN : suppression libre
     *  - Uploader original        : peut supprimer sa propre pièce jointe
     *                               si le ticket n'est pas en statut terminal
     */
    private function canDelete(TicketAttachment $attachment, User $user): bool
    {
        if ($this->isManager()) {
            return true;
        }

        $ticket = $attachment->getTicket();

        // Ticket terminal → pièce jointe immuable
        if ($ticket !== null && $ticket->getStatus()->isReadOnly()) {
            return false;
        }

        // L'uploader peut supprimer sa propre pièce jointe
        return $attachment->getUploadedBy()?->getId() === $user->getId();
    }

    // -------------------------------------------------------------------------
    // Helpers de rôle
    // -------------------------------------------------------------------------

    private function isManager(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }
}
