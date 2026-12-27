<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Prospecter\Core\Accounts\Contract\Event\AccountOpened;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\FailingReaction;
use Tests\Core\Acceptance\FailingReactionHandler;
use Tests\Core\Acceptance\ProspectEachOnTheOpening;
use Tests\Core\Acceptance\ProspectOnTheOpeningHandler;
use Tests\Core\Acceptance\ReactToTheOpening;

final class AllOrNothingContext implements Context
{
    use SharesTheScenario;

    /** @var array<string, OrganizationId> each organization the reaction prospects, by its name */
    private array $prospectedByTheReaction = [];

    #[Given('une réaction à l\'ouverture d\'un compte qui refuse : :message')]
    public function aReactionToTheOpeningOfAnAccountRefuses(string $message): void
    {
        $this->application->alsoReactWith(new FailingReaction(), new FailingReactionHandler(BusinessRuleViolation::because($message)));
    }

    #[Given('une réaction à l\'ouverture d\'un compte qui échoue')]
    public function aReactionToTheOpeningOfAnAccountFails(): void
    {
        $this->application->alsoReactWith(new FailingReaction(), new FailingReactionHandler(new \RuntimeException('The reaction failed')));
    }

    #[Given('une réaction à l\'ouverture d\'un compte qui prospecte :name puis échoue')]
    public function aReactionToTheOpeningOfAnAccountProspectsThenFails(string $name): void
    {
        $this->prospectedByTheReaction[$name] = $id = new OrganizationId($this->application->newIdentity());
        $this->application->alsoReactWith(new FailingReaction(), new FailingReactionHandler(new \RuntimeException('The reaction failed'), function (ReactToTheOpening $command) use ($id, $name): void {
            $founder = new Gesture(new AccountId($command->accountId), new MemberId($command->founderId), $command->executedAt);
            $this->application->organizations->save(Organization::prospectedBy($founder, $id, new StartingPoint(new LegalIdentity($name), new ContactDetails())));
        }));
    }

    #[Given('une réaction à l\'ouverture d\'un compte qui prospecte :first et :second, et échoue pour :failing')]
    public function aReactionToTheOpeningOfAnAccountProspectsEachAndFailsForOne(string $first, string $second, string $failing): void
    {
        foreach ([$first, $second] as $name) {
            $this->prospectedByTheReaction[$name] = new OrganizationId($this->application->newIdentity());
        }

        $names = array_flip(array_map(static fn (OrganizationId $id): string => $id->value, $this->prospectedByTheReaction));
        $this->application->alsoReactWith(new ProspectEachOnTheOpening($names), new ProspectOnTheOpeningHandler($this->application->organizations, $failing));
    }

    /**
     * Holds the reactions back, as the worker runs them a moment after the gesture. A client request in the meantime
     * reads the state before them.
     */
    #[Given('les réactions aux gestes n\'ont pas encore suivi')]
    public function theReactionsHaveNotFollowedYet(): void
    {
        $this->application->events->holdTheReactions();
    }

    #[Given('le prochain enregistrement est refusé : :message')]
    public function theNextCommitIsRefused(string $message): void
    {
        $this->application->refuseTheNextCommit(BusinessRuleViolation::because($message));
    }

    #[Then('l\'ouverture du compte attend en file d\'échec : :message')]
    public function theOpeningOfTheAccountWaitsInTheFailures(string $message): void
    {
        $failures = array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(AccountOpened::class));

        Expect::same([$message], $failures);
    }

    #[Then('aucune organisation :name n\'est prospectée')]
    public function noOrganizationIsProspected(string $name): void
    {
        Expect::same([], $this->application->organizations->ofIds([$this->prospectedByTheReactionNamed($name)]));
    }

    #[Then('l\'organisation :name est prospectée')]
    public function theOrganizationIsProspected(string $name): void
    {
        Expect::same(1, count($this->application->organizations->ofIds([$this->prospectedByTheReactionNamed($name)])));
    }

    private function prospectedByTheReactionNamed(string $name): OrganizationId
    {
        return $this->prospectedByTheReaction[$name] ?? throw new \LogicException(sprintf('No reaction prospects %s', $name));
    }

    #[Then('rien n\'est écrit')]
    public function nothingIsWritten(): void
    {
        Expect::that($this->application->database->isEmpty(), 'Something is written');
    }
}
