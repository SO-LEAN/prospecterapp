<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\PHPStan\EventStorming\Elsewhere;
use Prospecter\PHPStan\EventStorming\Model;
use Prospecter\PHPStan\EventStorming\ReadModelLabels;
use Prospecter\PHPStan\EventStorming\SharedReadModelLabels;
use Prospecter\PHPStan\EventStorming\Sticky;
use Prospecter\PHPStan\EventStorming\StickyType;

final class ReadModelLabelsTest extends TestCase
{
    public function testTwoViewsSharingALabelAreEachNamedAfterTheirQuery(): void
    {
        $models = ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'ViewTimeline', 'Timeline'), self::readModel('Till', 'ViewUpcomingExchanges', 'Timeline'))]);

        self::assertSame(['Timeline', 'Upcoming exchanges'], self::labelsOf($models));
    }

    public function testAViewWithALabelOfItsOwnKeepsIt(): void
    {
        $models = ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'ViewMyDay', 'My agenda'), self::readModel('Till', 'ViewTimeline', 'Timeline'))]);

        self::assertSame(['My agenda', 'Timeline'], self::labelsOf($models));
    }

    public function testTheCopiesOfOneViewOnTwoWallsShareNoLabel(): void
    {
        $myDay = self::readModel('Till', 'ViewMyDay', 'My agenda');

        self::assertSame(['My agenda', 'My agenda'], self::labelsOf(ReadModelLabels::distinct([self::modelOf('Till', $myDay), self::modelOf('Shop', $myDay)])));
    }

    public function testAViewKeepsALabelItSharesWithACommand(): void
    {
        $command = new Sticky('command:Book', 'command:Book', StickyType::Command, 'My agenda', [], 'Book', 'Book', 'Till', null);
        $models = ReadModelLabels::distinct([self::modelOf('Till', $command, self::readModel('Till', 'ViewMyDay', 'My agenda'))]);

        self::assertSame(['My agenda', 'My agenda'], self::labelsOf($models));
    }

    public function testAPostItOfAnotherWallLeadsToAViewByItsNewLabel(): void
    {
        $port = new Sticky('externalSystem:Agenda', 'externalSystem:Agenda', StickyType::ExternalSystem, 'Agenda', [], 'Agenda', 'Agenda', 'Shop', null, answers: [new Elsewhere('Till', 'readModel:ViewUpcomingExchanges', 'Timeline')]);
        $models = ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'ViewTimeline', 'Timeline'), self::readModel('Till', 'ViewUpcomingExchanges', 'Timeline')), self::modelOf('Shop', $port)]);

        self::assertEquals([new Elsewhere('Till', 'readModel:ViewUpcomingExchanges', 'Upcoming exchanges')], $models[1]->stickies[0]->answers);
    }

    public function testAPostItOfAnotherWallLeadsToAViewWithALabelOfItsOwnByThatLabel(): void
    {
        $port = new Sticky('externalSystem:Agenda', 'externalSystem:Agenda', StickyType::ExternalSystem, 'Agenda', [], 'Agenda', 'Agenda', 'Shop', null, answers: [new Elsewhere('Till', 'readModel:ViewMyDay', 'My agenda')]);
        $models = ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'ViewMyDay', 'My agenda'), self::readModel('Till', 'ViewTimeline', 'Timeline'), self::readModel('Till', 'ViewUpcomingExchanges', 'Timeline')), self::modelOf('Shop', $port)]);

        self::assertEquals([new Elsewhere('Till', 'readModel:ViewMyDay', 'My agenda')], $models[1]->stickies[0]->answers);
    }

    public function testViewsOfTwoContextsMayShareALabel(): void
    {
        $models = ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'CompareWithContact', 'Comparison')), self::modelOf('Shop', self::readModel('Shop', 'CompareWithOrganization', 'Comparison'))]);

        self::assertSame(['Comparison', 'Comparison'], self::labelsOf($models));
    }

    public function testViewsStillSharingALabelAfterTheirQueriesFailTheGenerationThatNamesThem(): void
    {
        $this->expectExceptionObject(SharedReadModelLabels::named(['Till: ViewHistory, ViewTimeline']));

        ReadModelLabels::distinct([self::modelOf('Till', self::readModel('Till', 'ViewTimeline', 'Agenda'), self::readModel('Till', 'ViewPlanning', 'Agenda'), self::readModel('Till', 'ViewHistory', 'Timeline'))]);
    }

    private static function modelOf(string $context, Sticky ...$stickies): Model
    {
        return new Model($context, [], array_values($stickies), []);
    }

    private static function readModel(string $context, string $query, string $label): Sticky
    {
        $class = \sprintf('Prospecter\Core\%s\Application\%s\%s', $context, $query, $query);

        return new Sticky(StickyType::ReadModel->value.':'.$class, StickyType::ReadModel->value.':'.$query, StickyType::ReadModel, $label, [], $query, $class, $context, null);
    }

    /**
     * @param list<Model> $models
     *
     * @return list<string>
     */
    private static function labelsOf(array $models): array
    {
        return array_merge(...array_map(static fn (Model $model): array => array_map(static fn (Sticky $sticky): string => $sticky->label, $model->stickies), $models));
    }
}
