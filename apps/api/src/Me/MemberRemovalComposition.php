<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MemberRemovalResource;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Member\ViewMyTeam\KeptTeam;
use Prospecter\Core\Accounts\Application\Member\ViewMyTeam\ViewMyTeam;
use Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress\KeptWorkInProgress;
use Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress\ViewWorkInProgress;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Composes a member's removal (ADR 0217). Prospecting counts what they still have in progress in my account only when
 * Accounts offers me their removal.
 */
final readonly class MemberRemovalComposition
{
    private const string REMOVE = 'RemoveAMember';

    public function __construct(
        #[Target]
        private QueryHandler $viewMyTeam,
        #[Target]
        private QueryHandler $viewWorkInProgress,
    ) {
    }

    /**
     * @throws AccessDeniedException when Accounts does not offer me their removal
     */
    public function read(string $me, string $accountId, string $member, \DateTimeImmutable $at): MemberRemovalResource
    {
        $this->ensureRemovable($me, $member);
        $kept = new KeptWorkInProgress();
        $this->viewWorkInProgress->__invoke(new ViewWorkInProgress($accountId, $member, $at), $kept);

        return new MemberRemovalResource($kept->workInProgress->upcomingExchanges, $kept->workInProgress->openToDos);
    }

    private function ensureRemovable(string $me, string $member): void
    {
        $team = new KeptTeam();
        $this->viewMyTeam->__invoke(new ViewMyTeam($me), $team);

        if (!array_any($team->team->members, static fn (Teammate $teammate): bool => $member === $teammate->memberId && in_array(self::REMOVE, $team->team->intentsOn($teammate, $me), true))) {
            throw new AccessDeniedException();
        }
    }
}
