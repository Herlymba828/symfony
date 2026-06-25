<?php

namespace App\Tests\Entity;

use App\Entity\Ticket;
use App\Entity\TicketComment;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class TicketCommentEntityTest extends TestCase
{
    private function makeComment(): TicketComment
    {
        $user = new User();
        $user->setEmail('author@example.com');
        
        $ticket = new Ticket();
        $ticket->setTitle('Test Ticket');
        
        $comment = new TicketComment();
        $comment->setTicket($ticket);
        $comment->setAuthor($user);
        $comment->setContent('Test comment content');
        $comment->setCreatedAt(new \DateTimeImmutable());
        
        return $comment;
    }

    public function testGettersAndSetters(): void
    {
        $comment = $this->makeComment();

        $this->assertSame('Test comment content', $comment->getContent());
        $this->assertNotNull($comment->getTicket());
        $this->assertNotNull($comment->getAuthor());
        $this->assertNull($comment->getId());
    }
}
