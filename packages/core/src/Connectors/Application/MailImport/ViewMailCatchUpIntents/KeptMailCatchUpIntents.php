<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\ViewMailCatchUpIntents;

final class KeptMailCatchUpIntents implements ViewMailCatchUpIntentsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $possibleIntents = [];

    public function present(array $possibleIntents): void
    {
        $this->possibleIntents = $possibleIntents;
    }
}
