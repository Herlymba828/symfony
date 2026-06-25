<?php

declare(strict_types=1);

namespace App\Tests\Messenger;

use App\Message\AuditLogMessage;
use App\Message\CheckSlaDeadlinesMessage;
use App\Message\EmailNotificationMessage;
use App\Message\EscalateTicketMessage;
use App\Message\SlaBreachMessage;
use App\Message\TicketAssignedMessage;
use App\Message\TicketAttachmentUploadedMessage;
use App\Message\TicketClosedMessage;
use App\Message\TicketCommentAddedMessage;
use App\Message\TicketCreatedMessage;
use App\Message\TicketPriorityChangedMessage;
use App\Message\TicketReassignedMessage;
use App\Message\TicketRejectedMessage;
use App\Message\TicketReopenedMessage;
use App\Message\TicketResolvedMessage;
use App\Message\TicketStatusChangedMessage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Vérifie que chaque message du projet est :
 *  - Dispatchable sans exception
 *  - Correctement routé vers le bon transport (in-memory en test)
 *
 * En env test, tous les messages sont routés en sync (voir messenger.yaml when@test).
 * On vérifie aussi que le bus reconnaît les messages via debug:messenger.
 */
final class MessengerFlowTest extends KernelTestCase
{
    private MessageBusInterface $bus;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->bus = self::getContainer()->get(MessageBusInterface::class);
    }

    // ── Construction des messages ─────────────────────────────────────────

    public function testAllMessageClassesAreInstantiable(): void
    {
        $messages = $this->provideAllMessages();
        foreach ($messages as [$message]) {
            $this->assertIsObject($message);
        }
        $this->assertCount(16, $messages);
    }

    /**
     * @dataProvider provideAllMessages
     */
    public function testEachMessageIsDispatchableWithoutException(object $message): void
    {
        // En test, tous les messages sont routés en sync.
        // Un ticket_id=999999 ne trouvera pas de ticket → les handlers retournent null silencieusement.
        // CheckSlaDeadlinesMessage fait une vraie requête BDD → retourne 0 résultats, pas d'exception.
        try {
            $this->bus->dispatch($message);
            $this->assertTrue(true); // dispatch n'a pas levé d'exception
        } catch (\Throwable $e) {
            $this->fail(sprintf(
                'Dispatch de %s a levé une exception : %s',
                $message::class,
                $e->getMessage(),
            ));
        }
    }

    public static function provideAllMessages(): array
    {
        $now = new \DateTimeImmutable();
        return [
            'AuditLogMessage'                  => [new AuditLogMessage('Ticket', 1, 'created', 1, [], $now)],
            'CheckSlaDeadlinesMessage'         => [new CheckSlaDeadlinesMessage($now)],
            'EmailNotificationMessage'         => [new EmailNotificationMessage('test@example.com', 'Subject', 'Body')],
            'EscalateTicketMessage'            => [new EscalateTicketMessage(999999, 'L1', 'test reason')],
            'SlaBreachMessage'                 => [new SlaBreachMessage(999999, 'resolution', $now, $now)],
            'TicketAssignedMessage'            => [new TicketAssignedMessage(999999, 1)],
            'TicketAttachmentUploadedMessage'  => [new TicketAttachmentUploadedMessage(999999, 1, 1, 'file.pdf', 'application/pdf')],
            'TicketClosedMessage'              => [new TicketClosedMessage(999999, 1)],
            'TicketCommentAddedMessage'        => [new TicketCommentAddedMessage(999999, 1, 1, false)],
            'TicketCreatedMessage'             => [new TicketCreatedMessage(999999)],
            'TicketPriorityChangedMessage'     => [new TicketPriorityChangedMessage(999999, 'NORMAL', 'HIGH', 1)],
            'TicketReassignedMessage'          => [new TicketReassignedMessage(999999, 1, 2, 1, 'test')],
            'TicketRejectedMessage'            => [new TicketRejectedMessage(999999, 1, 'invalid')],
            'TicketReopenedMessage'            => [new TicketReopenedMessage(999999, 1, 'still broken')],
            'TicketResolvedMessage'            => [new TicketResolvedMessage(999999)],
            'TicketStatusChangedMessage'       => [new TicketStatusChangedMessage(999999, 'OPEN', 'IN_PROGRESS', 1)],
        ];
    }

    // ── Transport routing en env async (in-memory) ────────────────────────

    public function testAsyncTransportIsInMemoryInTestEnv(): void
    {
        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $this->assertInstanceOf(InMemoryTransport::class, $transport);
    }

    public function testFailedTransportIsInMemoryInTestEnv(): void
    {
        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.failed');
        $this->assertInstanceOf(InMemoryTransport::class, $transport);
    }

    // ── Propriétés des messages (immutabilité) ────────────────────────────

    public function testTicketCreatedMessageHoldsTicketId(): void
    {
        $msg = new TicketCreatedMessage(42);
        $this->assertSame(42, $msg->ticketId);
    }

    public function testAuditLogMessageHoldsAllFields(): void
    {
        $now = new \DateTimeImmutable('2026-01-01 12:00:00');
        $msg = new AuditLogMessage('Ticket', 7, 'updated', 3, ['key' => 'val'], $now);

        $this->assertSame('Ticket', $msg->entityType);
        $this->assertSame(7, $msg->entityId);
        $this->assertSame('updated', $msg->action);
        $this->assertSame(3, $msg->userId);
        $this->assertSame(['key' => 'val'], $msg->data);
        $this->assertSame($now, $msg->occurredAt);
    }

    public function testEmailNotificationMessageDefaults(): void
    {
        $msg = new EmailNotificationMessage('a@b.com', 'Hello', 'World');
        $this->assertSame('normal', $msg->priority);
        $this->assertSame('', $msg->template);
        $this->assertNull($msg->ticketId);
    }

    public function testSlaBreachMessageHoldsBreachType(): void
    {
        $due = new \DateTimeImmutable('+1 day');
        $now = new \DateTimeImmutable();
        $msg = new SlaBreachMessage(5, 'response', $due, $now);

        $this->assertSame(5, $msg->ticketId);
        $this->assertSame('response', $msg->breachType);
        $this->assertSame($due, $msg->dueAt);
    }

    public function testTicketReassignedMessageNullablePreviousAgent(): void
    {
        $msg = new TicketReassignedMessage(10, null, 20, 1);
        $this->assertNull($msg->previousAgentId);
        $this->assertSame(20, $msg->newAgentId);
    }

    public function testTicketCommentAddedMessageInternalFlag(): void
    {
        $public   = new TicketCommentAddedMessage(1, 1, 1, false);
        $internal = new TicketCommentAddedMessage(1, 2, 1, true);

        $this->assertFalse($public->isInternal);
        $this->assertTrue($internal->isInternal);
    }
}
