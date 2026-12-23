<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Service;

use Prospecter\Core\Prospecting\Domain\Exception\ExchangeAlreadyNoted;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeErasedBefore;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Fingerprinted;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/** The rule covers the account's whole base, which no single exchange reaches (ADR 0039, 0166). */
final readonly class NotedOnce
{
    public function __construct(private ExchangeRepository $exchanges)
    {
    }

    /**
     * @throws ExchangeAlreadyNoted|ExchangeErasedBefore
     */
    public function ensureFirst(Exchange $exchange): void
    {
        $fingerprint = $exchange->fingerprint();
        $noted = null === $fingerprint ? null : $this->keptUnder($exchange->accountId(), $fingerprint);

        if (null !== $noted) {
            throw ExchangeAlreadyNoted::because('This exchange was already logged', context: ['exchange' => $noted->value]);
        }
    }

    /**
     * @throws ExchangeErasedBefore
     */
    public function keptUnder(AccountId $accountId, ExchangeFingerprint $fingerprint): ?ExchangeId
    {
        $noted = $this->exchanges->fingerprinted($accountId, $fingerprint);

        if (null !== $noted?->erasure) {
            throw ExchangeErasedBefore::because('This exchange was erased, so it is not logged again', context: ['erasedBy' => $noted->erasure->by->value, 'erasedAt' => $noted->erasure->at->format(\DATE_ATOM)]);
        }

        return $noted?->exchange;
    }

    public function fingerprintUnlessNotedBefore(Exchange $exchange): void
    {
        if (null !== $this->notedBefore($exchange)) {
            $exchange->leaveItsFingerprint();
        }
    }

    private function notedBefore(Exchange $exchange): ?Fingerprinted
    {
        $fingerprint = $exchange->fingerprint();

        return null === $fingerprint ? null : $this->exchanges->fingerprinted($exchange->accountId(), $fingerprint);
    }
}
