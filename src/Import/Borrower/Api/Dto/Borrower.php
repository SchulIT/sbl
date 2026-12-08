<?php

namespace App\Import\Borrower\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class Borrower {

    #[Assert\NotBlank]
    public string $barcodeId;

    #[Assert\NotBlank]
    public string $firstname;

    #[Assert\NotBlank]
    public string $lastname;

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    public string $email;

    public string|null $grade = null;
}
