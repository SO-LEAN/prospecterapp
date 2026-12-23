<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;

/**
 * ADR 0095.
 */
final readonly class TransactionalCommandHandler implements CommandHandler
{
    public function __construct(private CommandHandler $handler, private UnitOfWork $unitOfWork)
    {
    }

    public function __invoke(object $command): void
    {
        $this->unitOfWork->begin();

        try {
            $this->handler->__invoke($command);
            $this->unitOfWork->commit();
        } finally {
            $this->unitOfWork->discard();
        }
    }
}
