<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewColleaguesToTransferToOutput extends OutputPort
{
    /**
     * @param list<string> $memberIds in the order asked, none when the prospector does not hold the contact
     */
    public function present(array $memberIds): void;
}
