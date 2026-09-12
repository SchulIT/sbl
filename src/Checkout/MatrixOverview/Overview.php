<?php

namespace App\Checkout\MatrixOverview;

use App\Entity\Book;

readonly class Overview {

    /**
     * @param BorrowerCheckouts[] $borrowerCheckouts
     * @param Book[] $books
     */
    public function __construct(
        public array $borrowerCheckouts,
        public array $books
    ) { }
}