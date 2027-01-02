<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ChangeMyLanguage;

use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class ChangeMyLanguageHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private MemberRepository $members,
        private Events $events,
    ) {
    }

    public function __invoke(ChangeMyLanguage $command): void
    {
        $me = $this->members->get(new MemberId($command->memberId));
        $me->changeLanguage(Language::ofCode($command->language), at: $command->executedAt);
        $this->members->save($me);
        $this->publishWhatHappenedTo($me);
    }
}
