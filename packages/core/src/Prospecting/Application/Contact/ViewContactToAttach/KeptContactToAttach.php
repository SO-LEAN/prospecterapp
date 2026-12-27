<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewContactToAttach;

use Prospecter\Core\Prospecting\Application\ContactToAttachInList;

final class KeptContactToAttach implements ViewContactToAttachOutput
{
    public private(set) ?ContactToAttachInList $contactToAttach = null;

    public function present(?ContactToAttachInList $contactToAttach): void
    {
        $this->contactToAttach = $contactToAttach;
    }
}
