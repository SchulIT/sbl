<?php

namespace App\Sorting;

use App\Entity\Borrower;
use Override;

/**
 * @implements SortingStrategyInterface<Borrower>
 */
readonly class BorrowerStrategy implements SortingStrategyInterface {

    public function __construct(
        private StringStrategy $stringStrategy
    ) {

    }

    #[Override]
    public function compare($objectA, $objectB): int {
        $cmp = $this->stringStrategy->compare($objectA->getLastname(), $objectB->getLastname());

        if($cmp === 0) {
            $cmp = $this->stringStrategy->compare($objectA->getFirstname(), $objectB->getFirstname());
        }

        return $cmp;
    }
}