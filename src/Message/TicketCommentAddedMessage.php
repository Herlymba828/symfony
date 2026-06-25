<?php

namespace App\Message;

final class TicketCommentAddedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $commentId,
        public readonly int $authorId,
        public readonly bool $isInternal,
    ) {
    }
}
