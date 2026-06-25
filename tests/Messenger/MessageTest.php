<?php

namespace App\Tests\Messenger;

use App\Message\TicketCreatedMessage;
use PHPUnit\Framework\TestCase;

final class MessageTest extends TestCase
{
    public function testTicketCreatedMessage(): void
    {
        $message = new TicketCreatedMessage(123);
        $this->assertInstanceOf(TicketCreatedMessage::class, $message);
        $this->assertEquals(123, $message->ticketId);
    }
}
