<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\ConditionFailed;
use Symfony\Component\Clock\ClockInterface;

/**
 * Applies a reaction's command again when a condition without a refusal, or another transaction on the same items,
 * cancels its transaction. It retries three times at most, after a short random wait (ADR 0104).
 */
final readonly class ConflictRetries
{
    private const int RETRIES_OF_A_CONFLICT = 3;
    private const int LONGEST_WAIT_BEFORE_A_RETRY_IN_MS = 100;

    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param \Closure(): void $command
     *
     * @throws \Throwable what the command throws: any failure at once, a conflict after its last retry
     */
    public function apply(\Closure $command): void
    {
        for ($retry = 1;; ++$retry) {
            try {
                $command();

                return;
            } catch (ConditionFailed $conflict) {
                if ($retry > self::RETRIES_OF_A_CONFLICT) {
                    throw $conflict;
                }

                $this->clock->sleep(random_int(1, self::LONGEST_WAIT_BEFORE_A_RETRY_IN_MS) / 1000);
            }
        }
    }
}
