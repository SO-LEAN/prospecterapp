<?php

declare(strict_types=1);

namespace Tests\App\Keys;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

class RebuildKeysCommandTest extends ApiTestCase
{
    public function testTheKeysOfEveryAggregateAreWrittenAgain(): void
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:keys:rebuild'));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertMatchesRegularExpression('/Wrote the keys of \d+ organizations, \d+ persons, \d+ exchanges, \d+ accounts, \d+ members, \d+ sign-ups and \d+ to-dos\./', (string) preg_replace('/\s+/', ' ', $tester->getDisplay()));
        $this->assertSame(Command::SUCCESS, $tester->execute([]));
    }

    public function testTheFormerNameIsGone(): void
    {
        $this->assertFalse(new Application(self::$kernel ?? self::bootKernel())->has('app:search:rebuild'));
    }
}
