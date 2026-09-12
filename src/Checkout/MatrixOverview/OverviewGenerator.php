<?php

namespace App\Checkout\MatrixOverview;

use App\Entity\Borrower;
use App\Repository\CheckoutRepositoryInterface;
use App\Sorting\BookStrategy;
use App\Sorting\BorrowerStrategy;
use App\Sorting\Sorter;
use App\Utils\ArrayUtils;

readonly class OverviewGenerator {
    public function __construct(
        private CheckoutRepositoryInterface $checkoutRepository,
        private Sorter $sorter,
    ) { }

    /**
     * @param Borrower[] $borrowers
     * @return Overview
     */
    public function generate(array $borrowers): Overview {
        $this->sorter->sort($borrowers, BorrowerStrategy::class);

        $books = [ ];
        $borrowerCheckoutsList = [ ];

        foreach($borrowers as $borrower) {
            $borrowerCheckouts = new BorrowerCheckouts($borrower);
            $activeCheckouts = $this->checkoutRepository->findActiveByBorrower($borrower);

            foreach($activeCheckouts as $activeCheckout) {
                $books[] = $activeCheckout->getBookCopy()->getBook();
                $borrowerCheckouts->addCheckout($activeCheckout);
            }

            $borrowerCheckoutsList[] = $borrowerCheckouts;
        }

        $books = ArrayUtils::unique($books);
        $this->sorter->sort($books, BookStrategy::class);

        return new Overview($borrowerCheckoutsList, $books);
    }
}