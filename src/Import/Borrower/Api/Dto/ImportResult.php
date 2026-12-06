<?php

namespace App\Import\Borrower\Api\Dto;

class ImportResult {
    public function __construct(
        public int $added,
        public int $updated,
        public int $removed,
        public int $notRemoved
    ) {

    }
}
