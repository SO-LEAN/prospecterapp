<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

class DynamoExchangeFactRepositoryTest extends ApiTestCase
{
    private const string CALL = '0190a1c0-0000-7000-8000-000000000ca1';

    public function testAFactIsFoundAsSaved(): void
    {
        $fact = new ExchangeFact(new AccountId(self::newIdentity()), new ExchangeId(self::CALL), 3, true, 'cancelled', new \DateTimeImmutable('2026-12-08 10:00:00'));

        $this->repository()->save($fact);

        $this->assertEquals($fact, $this->repository()->find($fact->accountId, $fact->id));
    }

    public function testAnErasureIsFoundWithoutStatusOrMoment(): void
    {
        $erased = new ExchangeFact(new AccountId(self::newIdentity()), new ExchangeId(self::CALL), 0, false, null, null);

        $this->repository()->save($erased);

        $this->assertEquals($erased, $this->repository()->find($erased->accountId, $erased->id));
    }

    public function testAnotherAccountsFactIsNotFound(): void
    {
        $this->repository()->save(new ExchangeFact(new AccountId(self::newIdentity()), new ExchangeId(self::CALL), 1, true, 'planned', new \DateTimeImmutable('2026-12-08 10:00:00')));

        $this->assertNull($this->repository()->find(new AccountId(self::newIdentity()), new ExchangeId(self::CALL)));
    }

    private function repository(): ExchangeFactRepository
    {
        return self::service(ExchangeFactRepository::class);
    }
}
