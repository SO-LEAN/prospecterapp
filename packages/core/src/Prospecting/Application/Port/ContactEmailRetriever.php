<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface ContactEmailRetriever
{
    /**
     * @throws UnknownContact unless the member reads the contact in clear
     */
    public function emailOf(MemberId $reader, ContactId $contact): ?string;
}
