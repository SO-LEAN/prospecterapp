<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\PHPStan\EventStorming\ActorLandings;
use Prospecter\PHPStan\EventStorming\Elsewhere;
use Prospecter\PHPStan\EventStorming\Link;
use Prospecter\PHPStan\EventStorming\Model;
use Prospecter\PHPStan\EventStorming\Sticky;
use Prospecter\PHPStan\EventStorming\StickyType;

final class ActorLandingsTest extends TestCase
{
    public function testAServiceReadByAPortThatIdentifiesTheActorLeadsToTheActorOfTheFirstUseCaseThatAsksIt(): void
    {
        $models = ActorLandings::of([self::accounts(), self::prospecting(identifiesTheActor: true)]);

        self::assertEquals([new Elsewhere('Prospecting', 'actor:ROLE_USER', 'Prospectors')], self::readersIn($models));
    }

    public function testAServiceReadByAPortThatTellsSomethingStillLeadsToThatPort(): void
    {
        $models = ActorLandings::of([self::accounts(), self::prospecting(identifiesTheActor: false)]);

        self::assertEquals([new Elsewhere('Prospecting', 'externalSystem:Prospectors', 'Prospectors')], self::readersIn($models));
    }

    public function testAPortThatNoActorReachesStillLeadsToItself(): void
    {
        $prospecting = self::prospecting(identifiesTheActor: true);
        $unsent = new Model('Prospecting', $prospecting->modules, $prospecting->stickies, [$prospecting->links[0]]);

        self::assertEquals([new Elsewhere('Prospecting', 'externalSystem:Prospectors', 'Prospectors')], self::readersIn(ActorLandings::of([self::accounts(), $unsent])));
    }

    public function testAPortOfTheSameNameInAnotherContextLeadsNowhereElse(): void
    {
        $prospecting = self::prospecting(identifiesTheActor: true);
        $booking = new Model('Booking', $prospecting->modules, $prospecting->stickies, $prospecting->links);

        self::assertEquals([new Elsewhere('Prospecting', 'externalSystem:Prospectors', 'Prospectors')], self::readersIn(ActorLandings::of([self::accounts(), $booking])));
    }

    public function testTheActorOfAUseCaseThatDoesNotAskThePortIsNoLanding(): void
    {
        $prospecting = self::prospecting(identifiesTheActor: true);
        $admin = new Sticky('actor:ROLE_ADMIN', 'actor:ROLE_ADMIN', StickyType::Actor, 'Admin', null, 'ROLE_ADMIN', null, 'Prospecting', null);
        $other = new Sticky('command:Tag', 'command:Tag', StickyType::Command, 'Tag', null, 'Tag', 'Tag', 'Prospecting', 'Organization');
        $withAnOtherUseCase = new Model('Prospecting', $prospecting->modules, [...$prospecting->stickies, $admin, $other], [new Link($admin->id, $other->id), new Link($other->id, 'externalSystem:Taggers'), ...$prospecting->links]);

        self::assertEquals([new Elsewhere('Prospecting', 'actor:ROLE_USER', 'Prospectors')], self::readersIn(ActorLandings::of([self::accounts(), $withAnOtherUseCase])));
    }

    public function testEachPortOfAWallThatIdentifiesTheActorLandsOnItsActor(): void
    {
        $prospecting = self::prospecting(identifiesTheActor: true);
        $readers = new Sticky('externalSystem:Readers', 'externalSystem:Readers', StickyType::ExternalSystem, 'Readers', null, 'Readers', 'Readers', 'Prospecting', null, identifiesTheActor: true);
        $withTwoPorts = new Model('Prospecting', $prospecting->modules, [$readers, ...$prospecting->stickies], [new Link('command:StartProspecting', $readers->id), ...$prospecting->links]);
        $accounts = self::accounts();
        $readByBoth = $accounts->withStickies([$accounts->stickies[0]->withReadBy([new Elsewhere('Prospecting', 'externalSystem:Prospectors', 'Prospectors'), new Elsewhere('Prospecting', 'externalSystem:Readers', 'Readers')])]);

        self::assertEquals(
            [new Elsewhere('Prospecting', 'actor:ROLE_USER', 'Prospectors'), new Elsewhere('Prospecting', 'actor:ROLE_USER', 'Readers')],
            self::readersIn(ActorLandings::of([$readByBoth, $withTwoPorts])),
        );
    }

    /**
     * @param list<Model> $models
     *
     * @return list<Elsewhere> what reads the service of Accounts
     */
    private static function readersIn(array $models): array
    {
        return $models[0]->stickies[0]->readBy;
    }

    private static function accounts(): Model
    {
        $service = new Sticky('readModel:ConsultMembers', 'readModel:ConsultMembers', StickyType::ReadModel, 'Members', null, 'ConsultMembers', 'ConsultMembers', 'Accounts', 'Member', readBy: [new Elsewhere('Prospecting', 'externalSystem:Prospectors', 'Prospectors')]);

        return new Model('Accounts', ['Member'], [$service], []);
    }

    private static function prospecting(bool $identifiesTheActor): Model
    {
        $port = new Sticky('externalSystem:Prospectors', 'externalSystem:Prospectors', StickyType::ExternalSystem, 'Prospectors', null, 'Prospectors', 'Prospectors', 'Prospecting', null, identifiesTheActor: $identifiesTheActor);
        $command = new Sticky('command:StartProspecting', 'command:StartProspecting', StickyType::Command, 'Start prospecting', null, 'StartProspecting', 'StartProspecting', 'Prospecting', 'Organization');
        $ai = new Sticky('actor:mcp', 'actor:mcp', StickyType::Actor, "Member's AI", null, 'mcp', null, 'Prospecting', null);
        $member = new Sticky('actor:ROLE_USER', 'actor:ROLE_USER', StickyType::Actor, 'Member', null, 'ROLE_USER', null, 'Prospecting', null);

        return new Model('Prospecting', ['Organization'], [$port, $command, $ai, $member], [
            new Link($command->id, $port->id),
            new Link($ai->id, $command->id),
            new Link($member->id, $command->id),
        ]);
    }
}
