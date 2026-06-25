<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class ResolveTicketInput
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 5000)]
    public ?string $resolutionNote = null;
}
