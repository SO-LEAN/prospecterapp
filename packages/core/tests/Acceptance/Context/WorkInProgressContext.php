<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultWorkInProgress\ConsultWorkInProgress;
use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;

/**
 * What a member still has in progress, as their administrator reads it before removing them.
 */
final class WorkInProgressContext implements Context
{
    use SharesTheScenario;

    private ?WorkInProgress $workInProgress = null;

    #[When('je regarde ce que :name a en cours')]
    public function iLookAtWhatTheMemberHasInProgress(string $name): void
    {
        $myAccount = $this->application->members->get(new MemberId($this->application->signedIn()))->accountId();
        $this->workInProgress = $this->application->consultWorkInProgress(new ConsultWorkInProgress($myAccount->value, $this->scenario->memberIdOf($name)->value, $this->application->now()));
    }

    #[Then('/^"(?<name>[^"]+)" a (?<exchanges>\d+) échanges? planifiés? à venir et (?<toDos>\d+) actions? à faire$/u')]
    public function hasInProgress(string $name, int $exchanges, int $toDos): void
    {
        $workInProgress = Expect::present($this->workInProgress, sprintf('What %s has in progress was expected', $name));

        Expect::same([$exchanges, $toDos], [$workInProgress->upcomingExchanges, $workInProgress->openToDos]);
    }
}
