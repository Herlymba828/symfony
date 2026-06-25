<?php

namespace App\Tests\Messenger;

use App\Message\TicketCreatedMessage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Serializer\SerializerInterface;

final class SerializationTest extends KernelTestCase
{
    public function testTicketMessageSerialization(): void
    {
        self::bootKernel();
        /** @var SerializerInterface $serializer */
        $serializer = self::getContainer()->get(SerializerInterface::class);
        
        $message = new TicketCreatedMessage(456);
        
        // Test serialization
        $serialized = $serializer->serialize($message, 'json');
        $this->assertJson($serialized);
        
        // Test deserialization
        $deserialized = $serializer->deserialize($serialized, TicketCreatedMessage::class, 'json');
        $this->assertInstanceOf(TicketCreatedMessage::class, $deserialized);
        $this->assertEquals($message->ticketId, $deserialized->ticketId);
    }
}
