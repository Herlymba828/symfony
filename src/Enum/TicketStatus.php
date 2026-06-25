<?php

namespace App\Enum;

enum TicketStatus: string
{
    case OPEN = 'OPEN';
    case ASSIGNED = 'ASSIGNED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PENDING = 'PENDING';
    case RESOLVED = 'RESOLVED';
    case CLOSED = 'CLOSED';
    case REJECTED = 'REJECTED';

    public function isReadOnly(): bool
    {
        return \in_array($this, [self::CLOSED, self::REJECTED], true);
    }
}
