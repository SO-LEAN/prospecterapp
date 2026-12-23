<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * It refuses as the endpoint refuses, because a tool adapts its endpoint's controller (ADR 0163).
 */
final readonly class ToolAccess
{
    public function __construct(private Security $security)
    {
    }

    public function member(): User
    {
        $member = $this->security->getUser();
        \assert($member instanceof User);

        return $member;
    }

    public function denyUnlessGranted(string $attribute, mixed $subject = null): void
    {
        $decision = new AccessDecision();

        if ($this->security->isGranted($attribute, $subject, $decision)) {
            return;
        }

        $denial = new AccessDeniedException($decision->getMessage());
        $denial->setAttributes([$attribute]);
        $denial->setSubject($subject);
        $denial->setAccessDecision($decision);

        throw $denial;
    }
}
