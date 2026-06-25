<?php

namespace App\Message;

final class TicketCreatedMessage
{
    public function __construct(public readonly int $ticketId)
    {
    }
}
