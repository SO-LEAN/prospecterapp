<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Service;

use Prospecter\Core\Accounts\Domain\Exception\LastAdministrator;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;

/**
 * An account keeps at least one administrator. The rule covers all of an account's members, which one member alone
 * cannot reach (ADR 0039).
 */
final readonly class AccountAdministrators
{
    public function __construct(private MemberRepository $members)
    {
    }

    /**
     * @throws LastAdministrator
     */
    public function ensureTheAccountKeepsOne(Member $changed): void
    {
        if (!$changed->administers() && !$this->members->isAdministeredByAnotherThan($changed->accountId(), $changed->id())) {
            throw LastAdministrator::wouldLeave();
        }
    }
}
