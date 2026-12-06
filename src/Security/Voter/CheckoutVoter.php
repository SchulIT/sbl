<?php

namespace App\Security\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CheckoutVoter extends Voter {

    public const string CHECKOUT = 'can-checkout-any';
    public const string RETURN = 'can-return-any';

    public const string SHOW_ANY = 'can-show-any';
    public const string RETURN_DATE = 'can-set-return-date';

    public function __construct(private readonly AccessDecisionManagerInterface $accessDecisionManager) { }

    protected function supports(string $attribute, mixed $subject): bool {
        return $attribute === self::CHECKOUT
            || $attribute === self::RETURN
            || $attribute === self::SHOW_ANY
            || $attribute === self::RETURN_DATE;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, Vote|null $vote = null): bool {
        if($attribute === self::RETURN_DATE) {
            return $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']);
        }

        return $this->accessDecisionManager->decide($token, ['ROLE_LENDER']);
    }
}