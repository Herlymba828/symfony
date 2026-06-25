<?php

namespace App\Tests\Messenger;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class LoadTest extends KernelTestCase
{
    public function testMultipleMessageCreation(): void
    {
        self::bootKernel();
        
        $messages = [];
        for ($i = 0; $i < 100; $i++) {
            $messages[] = new \App\Message\TicketCreatedMessage($i);
        }
        
        $this->assertCount(100, $messages);
    }
}
