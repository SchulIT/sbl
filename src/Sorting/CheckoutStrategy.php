<?php

namespace App\Sorting;

use App\Entity\Checkout;
use DateTimeImmutable;
use Override;
use SchulIT\CommonBundle\Helper\DateHelper;

/**
 * @implements SortingStrategyInterface<Checkout>
 */
readonly class CheckoutStrategy implements SortingStrategyInterface {

    public function __construct(
        private BookStrategy $bookStrategy,
        private DateHelper $dateHelper,
    ) {

    }

    #[Override]
    public function compare($objectA, $objectB): int {
        // Overdue checkouts should be placed at the top
        if($objectA->isOverdue(DateTimeImmutable::createFromMutable($this->dateHelper->getToday())) === true && $objectB->isOverdue(DateTimeImmutable::createFromMutable($this->dateHelper->getToday())) === false) {
            return -1;
        } else if($objectA->isOverdue(DateTimeImmutable::createFromMutable($this->dateHelper->getToday())) === false && $objectB->isOverdue(DateTimeImmutable::createFromMutable($this->dateHelper->getToday())) === true) {
            return 1;
        }

        return $this->bookStrategy->compare($objectA->getBookCopy()->getBook(), $objectB->getBookCopy()->getBook());
    }
}
