<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultColleaguesToTransferTo;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultColleaguesToTransferToOutput extends OutputPort
{
    /**
     * @param list<string> $memberIds the colleagues the contact may go to, in the order asked; none when the
     *                                prospector does not hold the contact
     */
    public function present(array $memberIds): void;
}
