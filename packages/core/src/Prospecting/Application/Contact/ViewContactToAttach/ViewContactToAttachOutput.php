<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewContactToAttach;

use Prospecter\Core\Prospecting\Application\ContactToAttachInList;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewContactToAttachOutput extends OutputPort
{
    public function present(?ContactToAttachInList $contactToAttach): void;
}
