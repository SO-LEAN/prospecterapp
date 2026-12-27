<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;

/**
 * ADR 0035, 0094.
 */
final readonly class RefusalTranslatingQueryHandler implements QueryHandler
{
    public function __construct(private QueryHandler $handler)
    {
    }

    public function __invoke(object $query, object $output): void
    {
        try {
            $this->handler->__invoke($query, $output);
        } catch (BusinessException $refusal) {
            throw UseCaseRefused::because($refusal);
        }
    }
}
