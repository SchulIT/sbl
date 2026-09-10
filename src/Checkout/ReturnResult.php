<?php

namespace App\Checkout;

use App\Entity\Borrower;

readonly class ReturnResult {
    public function __construct(
        public ?Borrower $borrower,
        public int $copies
    ) { }
}