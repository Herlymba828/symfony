<?php

namespace App\Domain\Ticket;

use App\Domain\Ticket\Exception\InvalidStatusTransitionException;
use App\Enum\TicketStatus;

/**
 * Service de domaine gérant le workflow de statuts des tickets.
 *
 * Graphe des transitions autorisées :
 *
 *   OPEN ──────────► ASSIGNED
 *   OPEN ──────────► IN_PROGRESS   (prise en charge directe sans assignation formelle)
 *   OPEN ──────────► REJECTED
 *
 *   ASSIGNED ──────► IN_PROGRESS
 *   ASSIGNED ──────► PENDING
 *   ASSIGNED ──────► OPEN          (désassignation, retour au pool)
 *
 *   IN_PROGRESS ───► PENDING       (en attente de réponse client)
 *   IN_PROGRESS ───► RESOLVED
 *
 *   PENDING ────────► IN_PROGRESS  (reprise après réponse client)
 *   PENDING ────────► RESOLVED
 *
 *   RESOLVED ───────► CLOSED       (validation par reporter ou manager)
 *   RESOLVED ───────► IN_PROGRESS  (réouverture si la résolution est insuffisante)
 *
 *   CLOSED ─────────► (aucune)     statut terminal
 *   REJECTED ───────► (aucune)     statut terminal
 */
final class TicketStatusTransitionService
{
    /** @var array<string, list<TicketStatus>> */
    private const TRANSITIONS = [
        'OPEN'        => [TicketStatus::ASSIGNED, TicketStatus::IN_PROGRESS, TicketStatus::REJECTED],
        'ASSIGNED'    => [TicketStatus::OPEN, TicketStatus::IN_PROGRESS, TicketStatus::PENDING],
        'IN_PROGRESS' => [TicketStatus::PENDING, TicketStatus::RESOLVED],
        'PENDING'     => [TicketStatus::IN_PROGRESS, TicketStatus::RESOLVED],
        'RESOLVED'    => [TicketStatus::CLOSED, TicketStatus::IN_PROGRESS],
        'CLOSED'      => [],
        'REJECTED'    => [],
    ];

    /**
     * Lève une exception si la transition est interdite.
     *
     * @throws InvalidStatusTransitionException
     */
    public function assertCanTransition(TicketStatus $from, TicketStatus $to): void
    {
        if (!$this->canTransition($from, $to)) {
            throw InvalidStatusTransitionException::fromTo($from, $to);
        }
    }

    /**
     * Retourne true si la transition est autorisée.
     * Une transition vers le même statut est toujours autorisée (idempotent).
     */
    public function canTransition(TicketStatus $from, TicketStatus $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return \in_array($to, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /**
     * Retourne la liste des statuts vers lesquels on peut transiter depuis $from.
     *
     * @return list<TicketStatus>
     */
    public function getAllowedTransitions(TicketStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }
}
