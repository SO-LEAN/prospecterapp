<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\PHPStan\EventStorming\FeatureTitles;

final class FeatureTitlesTest extends TestCase
{
    private const string FEATURES = __DIR__.'/Fixtures/features';

    public function testEachUseCaseTakesTheTitleOfEveryFeatureThatTagsIt(): void
    {
        self::assertSame(
            [
                'OpenBooking' => ['Activer et couper ma prise de rendez-vous'],
                'CloseBooking' => ['Activer et couper ma prise de rendez-vous'],
                'AddItem' => ['Ajouter un article au panier', 'Un article ajouté garde son prix'],
                'Till/Pay' => ['Régler ses achats'],
            ],
            new FeatureTitles(self::FEATURES)->byUseCase(),
        );
    }

    public function testAFeatureThatNamesNoUseCaseIsUntagged(): void
    {
        self::assertSame(['payer.feature'], new FeatureTitles(self::FEATURES)->untagged());
    }
}
