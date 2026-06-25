<?php

namespace App\Tests\Messenger;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Envelope;

final class DelayedMessageTest extends KernelTestCase
{
    public function testDelayStamp(): void
    {
        self::bootKernel();
        
        $message = new \App\Message\TicketCreatedMessage(1);
        $envelope = new Envelope($message, [new DelayStamp(1000)]);
        
        $this->assertCount(1, $envelope->all(DelayStamp::class));
        $this->assertEquals(1000, $envelope->last(DelayStamp::class)->getDelay());
    }
}
