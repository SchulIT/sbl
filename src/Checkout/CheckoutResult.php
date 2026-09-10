<?php

namespace App\Checkout;

readonly class CheckoutResult {
    public function __construct(
        public int $copies
    ) { }
}