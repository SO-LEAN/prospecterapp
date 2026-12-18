<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MemberRemovalResource;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\ConsultMyTeam;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\KeptTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultWorkInProgress\ConsultWorkInProgress;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultWorkInProgress\KeptWorkInProgress;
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
        private QueryHandler $consultMyTeam,
        #[Target]
        private QueryHandler $consultWorkInProgress,
    ) {
    }

    /**
     * @throws AccessDeniedException when Accounts does not offer me their removal
     */
    public function read(string $me, string $accountId, string $member, \DateTimeImmutable $at): MemberRemovalResource
    {
        $this->ensureRemovable($me, $member);
        $kept = new KeptWorkInProgress();
        $this->consultWorkInProgress->__invoke(new ConsultWorkInProgress($accountId, $member, $at), $kept);

        return new MemberRemovalResource($kept->workInProgress->upcomingExchanges, $kept->workInProgress->openToDos);
    }

    private function ensureRemovable(string $me, string $member): void
    {
        $team = new KeptTeam();
        $this->consultMyTeam->__invoke(new ConsultMyTeam($me), $team);

        if (!array_any($team->team->members, static fn (Teammate $teammate): bool => $member === $teammate->memberId && in_array(self::REMOVE, $teammate->intents, true))) {
            throw new AccessDeniedException();
        }
    }
}
