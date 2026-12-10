<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\Shared\Messaging\OutboxDelivery;
use App\Shared\Messaging\TransportedEvent;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\InMemoryEventBridge;

/**
 * The items of outbox still in the tables can be published again, those of the commits since a moment: harmless,
 * the reactions being idempotent.
 */
class RepublishOutboxCommandTest extends ApiTestCase
{
    private const array EVERY_PUBLISHING_CONTEXT = ['prospecter.accounts', 'prospecter.booking', 'prospecter.campaigns', 'prospecter.connectors', 'prospecter.personal-data', 'prospecter.prospecting.internal'];

    public function testTheOutboxSinceAMomentIsPublishedAgainFromEveryTableThatPublishes(): void
    {
        $this->publishThroughTheOutbox(...self::EVERY_PUBLISHING_CONTEXT);

        $this->assertSame(Command::SUCCESS, $this->republish($this->committedAt()->modify('-1 hour')));

        $this->assertEqualsCanonicalizing(self::EVERY_PUBLISHING_CONTEXT, array_column(array_merge(...$this->bus()->puts), 'Source'));
    }

    public function testTheOutboxOfTheCommitsBeforeTheMomentIsLeftAlone(): void
    {
        $this->publishThroughTheOutbox('prospecter.accounts');

        $this->republish($this->committedAt()->modify('+1 hour'));

        $this->assertSame([], $this->bus()->puts);
    }

    public function testTheMomentIsAsked(): void
    {
        $this->publishThroughTheOutbox('prospecter.accounts');
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:outbox:republish'));

        $this->assertSame(Command::INVALID, $tester->execute([]));
        $this->assertSame([], $this->bus()->puts);
    }

    private function publishThroughTheOutbox(string ...$sources): void
    {
        foreach ($sources as $source) {
            self::service(OutboxDelivery::class)->deliver(new TransportedEvent($source, 'Happened.v1', self::newIdentity(), '2026-11-10T09:00:00.000000Z', self::newIdentity(), null, 0, []));
        }
    }

    private function committedAt(): \DateTimeImmutable
    {
        return self::service(ClockInterface::class, 'app.commit_clock')->now();
    }

    private function republish(\DateTimeImmutable $since): int
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:outbox:republish'));

        return $tester->execute(['--since' => $since->format(\DATE_ATOM)]);
    }

    private function bus(): InMemoryEventBridge
    {
        return self::service(InMemoryEventBridge::class);
    }
}
