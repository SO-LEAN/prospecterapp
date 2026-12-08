<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization;

use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class SignUpMyOrganizationHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private SignUpRepository $signUps, private Events $events)
    {
    }

    public function __invoke(SignUpMyOrganization $command): void
    {
        $signUp = SignUp::start(
            new SignUpId($command->id),
            new AccountId($command->accountId),
            new LegalIdentity($command->corporateName, $command->form),
            $command->executedAt,
        );
        $this->signUps->save($signUp);
        $this->publishWhatHappenedTo($signUp);
    }
}
