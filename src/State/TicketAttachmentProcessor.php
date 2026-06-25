<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\TicketAttachment;
use App\Entity\User;
use App\Message\TicketAttachmentUploadedMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<TicketAttachment, TicketAttachment>
 */
final class TicketAttachmentProcessor implements ProcessorInterface
{
    private const ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'text/plain',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private KernelInterface $kernel,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): TicketAttachment
    {
        if (!$data instanceof TicketAttachment) {
            throw new BadRequestHttpException('Pièce jointe invalide.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new BadRequestHttpException('Authentification requise.');
        }

        $request = $context['request'] ?? null;
        $file = $request?->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new BadRequestHttpException('Fichier requis (multipart field: file).');
        }

        if ($file->getSize() > 10485760) {
            throw new BadRequestHttpException('Fichier trop volumineux (max 10 Mo).');
        }

        $mime = (string) $file->getMimeType();
        if (!\in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new BadRequestHttpException('Type MIME non autorisé.');
        }

        $storageDir = $this->kernel->getProjectDir() . '/var/storage/ticket_attachments';
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        $storedName = uniqid('att_', true) . '.' . ($file->guessExtension() ?: 'bin');
        $sizeBytes = (int) $file->getSize();
        $originalName = $file->getClientOriginalName();
        $file->move($storageDir, $storedName);

        $data->setUploadedBy($user);
        $data->setOriginalName($originalName);
        $data->setStoredName($storedName);
        $data->setMimeType($mime);
        $data->setSizeBytes($sizeBytes);
        $data->setStoragePath('ticket_attachments/' . $storedName);
        $data->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($data);
        $this->entityManager->flush();

        $ticket = $data->getTicket();
        if ($ticket !== null) {
            $this->messageBus->dispatch(new TicketAttachmentUploadedMessage(
                (int) $ticket->getId(),
                (int) $data->getId(),
                (int) $user->getId(),
                $originalName,
                $mime,
            ));
        }

        return $data;
    }
}
