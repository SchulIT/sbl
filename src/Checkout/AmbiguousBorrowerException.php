<?php

namespace App\Checkout;

use Throwable;

class AmbiguousBorrowerException extends \Exception {
    /**
     * @param int[] $borrowerIds
     * @param string $message
     * @param int $code
     * @param Throwable|null $previous
     */
    public function __construct(public readonly array $borrowerIds, string $message = "", int $code = 0, ?Throwable $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}