<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

use Prospecter\Core\Prospecting\Application\Port\MeetingPlaceRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ProposeMeetingPlaceHandler implements QueryHandler
{
    public function __construct(private MeetingPlaceRetriever $meetingPlaceRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ProposeMeetingPlace $query, ProposeMeetingPlaceOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->meetingPlaceRetriever->proposedFor(new ContactId($query->personId), $prospector->accountId)->placeFor($prospector->id->value));
    }
}
