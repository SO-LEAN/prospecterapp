<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms;

use Prospecter\Core\Accounts\Domain\Model\Platforms;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ChangeMyPlatformsHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private MemberRepository $members,
        private Events $events,
    ) {
    }

    public function __invoke(ChangeMyPlatforms $command): void
    {
        $me = $this->members->get(new MemberId($command->memberId));
        $me->changePlatforms(Platforms::at($command->addresses), at: $command->executedAt);
        $this->members->save($me);
        $this->publishWhatHappenedTo($me);
    }
}
