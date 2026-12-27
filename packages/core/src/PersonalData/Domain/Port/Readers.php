<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Port;

use Prospecter\Core\PersonalData\Domain\Exception\UnknownReader;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface Readers
{
    /**
     * @throws UnknownReader
     */
    public function readerFrom(MemberId $id): Reader;
}
