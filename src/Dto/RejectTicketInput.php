<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class RejectTicketInput
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 2000)]
    public ?string $reason = null;
}
