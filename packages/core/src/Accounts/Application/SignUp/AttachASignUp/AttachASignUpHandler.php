<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\AttachASignUp;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class AttachASignUpHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private SignUpRepository $signUps, private AccountRepository $accounts, private Events $events)
    {
    }

    public function __invoke(AttachASignUp $command): void
    {
        $signUp = $this->signUps->get(new SignUpId($command->id));
        $account = $this->accounts->get(new AccountId($command->accountId));
        $signUp->attachTo($account->id(), new ProfileId($command->profileId), array_map(Role::from(...), $command->roles), $command->executedAt);
        $this->signUps->save($signUp);
        $this->publishWhatHappenedTo($signUp);
    }
}
