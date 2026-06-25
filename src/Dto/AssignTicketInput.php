<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class AssignTicketInput
{
    #[Assert\NotBlank]
    #[Assert\Positive]
    public ?int $assigneeId = null;

    public ?string $reason = null;
}
