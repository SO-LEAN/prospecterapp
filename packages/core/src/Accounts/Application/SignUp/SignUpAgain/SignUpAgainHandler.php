<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpAgain;

use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;

final readonly class SignUpAgainHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private SignUpRepository $signUps, private Events $events)
    {
    }

    public function __invoke(SignUpAgain $command): void
    {
        $signUp = $this->signUps->get(new SignUpId($command->id));
        $signUp->signUpAgain(new LegalIdentity($command->corporateName, $command->form), $command->executedAt);
        $this->signUps->save($signUp);
        $this->publishWhatHappenedTo($signUp);
    }
}
