<?php

namespace App\Checkout;

use App\Controller\Return\XhrPreviewAction;
use Symfony\Component\Validator\Constraints as Assert;

class BulkSwapRequest {

    /**
     * @var int[]
     */
    #[Assert\Count(min: 1, max: XhrPreviewAction::MaxNumberOfCopies)]
    public array $returnCopies = [ ];

    public bool $canCheckout = true;

    #[Assert\NotBlank(allowNull: true)]
    public string|null $comment = null;

    /**
     * @var int[]
     */
    #[Assert\Count(min: 1, max: XhrPreviewAction::MaxNumberOfCopies)]
    public array $checkoutCopies = [ ];
}