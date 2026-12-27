<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;

interface ContactToAttachRepository
{
    public function find(ContactId $contact): ?ContactToAttach;

    public function save(ContactToAttach $contactToAttach): void;

    public function remove(ContactToAttach $contactToAttach): void;
}
