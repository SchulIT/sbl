<?php

namespace App\Checkout;

use App\Entity\Borrower;

readonly class SwapResult {
    public function __construct(
        public Borrower $borrower,
        public int $returnedCopies,
        public int $checkedOutCopies
    ) { }
}