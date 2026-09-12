<?php

namespace App\Checkout\MatrixOverview;

use App\Entity\Book;
use App\Entity\Borrower;
use App\Entity\Checkout;

class BorrowerCheckouts {

    /**
     * @var array<positive-int, Checkout[]>
     */
    private array $checkoutsByBook = [ ];

    public function __construct(
        public readonly Borrower $borrower
    ) { }

    public function addCheckout(Checkout $checkout): void {
        $book = $checkout->getBookCopy()->getBook();

        if(!isset($this->checkoutsByBook[$book->getId()])) {
            $this->checkoutsByBook[$book->getId()] = [ ];
        }

        $this->checkoutsByBook[$book->getId()][] = $checkout;
    }

    /**
     * @param Book $book
     * @return Checkout[]
     */
    public function getActiveBookCheckoutForBook(Book $book): array {
        if(!isset($this->checkoutsByBook[$book->getId()])) {
            return [ ];
        }

        return $this->checkoutsByBook[$book->getId()];
    }

    public function getActiveBookCheckoutCountForBook(Book $book): int {
        if(!isset($this->checkoutsByBook[$book->getId()])) {
            return 0;
        }

        return count($this->checkoutsByBook[$book->getId()]);
    }
}