<?php

namespace App\Message;

final class TicketAttachmentUploadedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $attachmentId,
        public readonly int $uploadedById,
        public readonly string $originalName,
        public readonly string $mimeType,
    ) {
    }
}
