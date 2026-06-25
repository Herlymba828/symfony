<?php

namespace App\Message;

final class TicketResolvedMessage
{
    public function __construct(public readonly int $ticketId)
    {
    }
}
