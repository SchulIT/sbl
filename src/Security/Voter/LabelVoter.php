<?php

namespace App\Security\Voter;

use App\Entity\LabelTemplate;
use Override;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class LabelVoter extends Voter {

    public const string ADD = 'add-label';
    public const string EDIT = 'edit';
    public const string SHOW = 'show';
    public const string SHOW_ANY = 'show-any-label';
    public const string REMOVE = 'remove';
    public const string PDF = 'generate-pdf-label';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager
    ) {

    }

    #[Override]
    protected function supports(string $attribute, mixed $subject): bool {
        return $attribute === self::ADD
            || $attribute === self::SHOW_ANY
            || $attribute === self::PDF
            || ($subject instanceof LabelTemplate && in_array($attribute, [self::EDIT, self::SHOW, self::REMOVE]));
    }

    #[Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, Vote|null $vote = null): bool {
        return $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']);
    }
}