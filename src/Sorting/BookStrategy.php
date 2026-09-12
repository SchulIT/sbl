<?php

namespace App\Sorting;

use App\Entity\Book;
use Override;

/**
 * @implements SortingStrategyInterface<Book>
 */
readonly class BookStrategy implements SortingStrategyInterface {

    public function __construct(
        private StringStrategy $stringStrategy
    ) {

    }

    #[Override]
    public function compare($objectA, $objectB): int {
        $cmp = $this->stringStrategy->compare($objectA->getTitle(), $objectB->getTitle());

        if($cmp === 0) {
            $cmp = $this->stringStrategy->compare($objectA->getSubtitle() ?? '', $objectB->getSubtitle() ?? '');
        }

        return $cmp;
    }
}