<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;

/**
 * ADR 0095.
 */
interface UnitOfWork
{
    public function begin(): void;

    /**
     * @throws BusinessException
     */
    public function commit(): void;

    public function discard(): void;
}
