<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

interface Fact
{
    public AccountId $accountId { get; }

    public Uuid $id { get; }

    public int $revision { get; }

    public bool $present { get; }

    public function contribution(): FiguresChange;
}
