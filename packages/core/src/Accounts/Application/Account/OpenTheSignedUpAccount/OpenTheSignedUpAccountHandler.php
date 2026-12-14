<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\OpenTheSignedUpAccount;

use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Opens the account as `OpenAccount` does, with the organization's identity read from the sign-up.
 */
final readonly class OpenTheSignedUpAccountHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private AccountRepository $accounts, private MySignUpRetriever $signUps, private Events $events)
    {
    }

    public function __invoke(OpenTheSignedUpAccount $command): void
    {
        $signUp = $this->signUps->of(new SignUpId($command->signUpId));
        $account = Account::openBy(
            new Gesture(new AccountId($command->accountId), new MemberId($command->signUpId), $command->executedAt),
            new ProfileId($command->founderProfileId),
            new LegalIdentity($signUp->organizationCorporateName, $signUp->organizationForm),
        );
        $this->accounts->save($account);
        $this->publishWhatHappenedTo($account);
    }
}
