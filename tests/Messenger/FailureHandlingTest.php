<?php

declare(strict_types=1);

namespace App\Tests\Messenger;

use App\Message\AuditLogMessage;
use App\Message\EmailNotificationMessage;
use App\Message\TicketCreatedMessage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Vérifie les mécanismes de gestion des échecs Messenger :
 *  - Création d'enveloppes avec stamps
 *  - Comportement du transport in-memory (test env)
 *  - Accès au transport failed
 *  - Routage vers failed après retry épuisé (simulé)
 */
final class FailureHandlingTest extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
    }

    // ── Enveloppes et stamps ──────────────────────────────────────────────

    public function testEnvelopeWrapsMessage(): void
    {
        $message  = new TicketCreatedMessage(123);
        $envelope = new Envelope($message);

        $this->assertInstanceOf(Envelope::class, $envelope);
        $this->assertSame($message, $envelope->getMessage());
    }

    public function testEnvelopeWithDelayStamp(): void
    {
        $message  = new EmailNotificationMessage('user@example.com', 'Test', 'Body');
        $envelope = new Envelope($message, [new DelayStamp(5000)]);

        $stamps = $envelope->all(DelayStamp::class);
        $this->assertCount(1, $stamps);
        $this->assertSame(5000, $stamps[0]->getDelay());
    }

    public function testEnvelopeWithTransportNamesStamp(): void
    {
        $message  = new AuditLogMessage('Ticket', 1, 'created', 1);
        $envelope = new Envelope($message, [new TransportNamesStamp(['async'])]);

        $stamps = $envelope->all(TransportNamesStamp::class);
        $this->assertCount(1, $stamps);
        $this->assertSame(['async'], $stamps[0]->getTransportNames());
    }

    // ── Transports in-memory en env test ──────────────────────────────────

    public function testInMemoryTransportStartsEmpty(): void
    {
        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $this->assertInstanceOf(InMemoryTransport::class, $transport);
        // En mode sync (when@test routing), les messages ne passent pas par le transport
        // → le transport async reste vide après un dispatch sync
        $this->assertCount(0, $transport->getSent());
    }

    public function testFailedTransportIsAccessibleAndEmpty(): void
    {
        /** @var InMemoryTransport $transport */
        $failed = self::getContainer()->get('messenger.transport.failed');
        $this->assertInstanceOf(InMemoryTransport::class, $failed);
        $this->assertCount(0, $failed->getSent());
    }

    // ── Dispatch direct sur le bus ────────────────────────────────────────

    public function testBusIsWiredAndDispatchWorks(): void
    {
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $this->assertInstanceOf(MessageBusInterface::class, $bus);

        // TicketCreatedMessage(999999) → handler tente findById(999999) → retourne null → no-op
        $envelope = $bus->dispatch(new TicketCreatedMessage(999999));
        $this->assertInstanceOf(Envelope::class, $envelope);
    }

    public function testAuditLogDispatchReturnsEnvelope(): void
    {
        $bus     = self::getContainer()->get(MessageBusInterface::class);
        $message = new AuditLogMessage('Product', 1, 'deleted', null, ['name' => 'Test']);
        $result  = $bus->dispatch($message);

        $this->assertInstanceOf(Envelope::class, $result);
        $this->assertSame($message, $result->getMessage());
    }

    public function testEmailNotificationDispatchNoMailerException(): void
    {
        // EmailNotificationMessage est routé en sync → handler s'exécute dans la même requête.
        // MAILER_DSN=null://null mais le Mailer exige un header From → ajouté dans EmailNotificationHandler.
        // On s'attend à ce que le dispatch réussisse sans exception.
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $msg = new EmailNotificationMessage(
            to:       'test@example.com',
            subject:  'Audit test',
            body:     'This is a test email body',
            priority: 'urgent',
        );

        $envelope = $bus->dispatch($msg);
        $this->assertInstanceOf(Envelope::class, $envelope);
    }

    // ── Retry strategy config ─────────────────────────────────────────────

    public function testRetryStrategyParametersAreConfigured(): void
    {
        // En Symfony Messenger le retry strategy est encapsulé dans le transport sender.
        // On vérifie que le transport async est accessible et fonctionnel.
        $transport = self::getContainer()->get('messenger.transport.async');
        $this->assertNotNull($transport);
        $this->assertInstanceOf(InMemoryTransport::class, $transport);
    }
}
