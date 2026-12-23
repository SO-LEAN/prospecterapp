<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RequestMyEmailChange;

use Prospecter\Core\Accounts\Domain\Exception\LoginEmailTaken;
use Prospecter\Core\Accounts\Domain\Exception\SameLoginEmail;
use Prospecter\Core\Accounts\Domain\Port\LoginEmailHolders;
use Prospecter\Core\Accounts\Domain\Port\LoginEmailVerifications;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class RequestMyEmailChangeHandler implements CommandHandler
{
    public function __construct(private LoginEmailHolders $loginEmailHolders, private LoginEmailVerifications $verifications)
    {
    }

    public function __invoke(RequestMyEmailChange $command): void
    {
        $member = new MemberId($command->memberId);
        $email = new Email($command->email);
        $holder = $this->loginEmailHolders->memberSigningInWith($email);

        if (true === $holder?->equals($member)) {
            throw SameLoginEmail::asNow();
        }

        if (null !== $holder) {
            throw LoginEmailTaken::byAMember();
        }

        $this->verifications->sendACodeTo($member, $email);
    }
}
