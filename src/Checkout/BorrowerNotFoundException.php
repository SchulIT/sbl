<?php

namespace App\Checkout;

use Throwable;

class BorrowerNotFoundException extends \Exception {
    public function __construct(public ?int $borrowerId, string $message = "", int $code = 0, ?Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}