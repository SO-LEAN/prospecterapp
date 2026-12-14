<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\RefuseASignUp;

use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;

final readonly class RefuseASignUpHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private SignUpRepository $signUps, private Events $events)
    {
    }

    public function __invoke(RefuseASignUp $command): void
    {
        $signUp = $this->signUps->get(new SignUpId($command->id));
        $signUp->refuse($command->executedAt);
        $this->signUps->save($signUp);
        $this->publishWhatHappenedTo($signUp);
    }
}
