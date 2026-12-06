<?php

namespace App\Import\Borrower\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class ImportBorrowerRequest {

    public bool $removeNonExisting = false;

    public BorrowerType $type = BorrowerType::Other;

    /**
     * @var Borrower[]
     */
    #[Assert\Count(min: 1)]
    #[Assert\Valid]
    public array $borrowers = [ ];
}
