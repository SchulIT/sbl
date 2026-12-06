<?php

namespace App\Import\Borrower\Api\Dto;

use App\Entity\BorrowerType as BorrowerEntityType;

enum BorrowerType: string {
    case Student = BorrowerEntityType::Student->value;
    case Teacher = BorrowerEntityType::Teacher->value;
    case Other = BorrowerEntityType::Other->value;

    public function toEntityType(): BorrowerEntityType {
        return BorrowerEntityType::from($this->value);
    }

    public function fromEntityType(BorrowerEntityType $entityType): BorrowerType {
        return self::from($entityType->value);
    }
}
