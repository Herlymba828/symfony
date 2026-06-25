<?php

namespace App\Message;

/**
 * Message générique pour l'envoi d'emails via la queue dédiée.
 * Découple l'envoi email du processeur principal.
 * Template Twig utilisé si fourni, sinon body HTML direct.
 */
final class EmailNotificationMessage
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $template = '',
        public readonly array $templateVars = [],
        public readonly string $priority = 'normal', // 'urgent' | 'normal' | 'low'
        public readonly ?int $ticketId = null,
    ) {
    }
}
