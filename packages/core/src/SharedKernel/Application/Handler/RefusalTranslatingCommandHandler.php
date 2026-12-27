<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;

/**
 * ADR 0035, 0094.
 */
final readonly class RefusalTranslatingCommandHandler implements CommandHandler
{
    public function __construct(private CommandHandler $handler)
    {
    }

    public function __invoke(object $command): void
    {
        try {
            $this->handler->__invoke($command);
        } catch (BusinessException $refusal) {
            throw UseCaseRefused::because($refusal);
        }
    }
}
