<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Domain\Model\MessageVariable;

/** The variables a campaign's message can hold, each written between braces. */
final class MessageVariableTest extends TestCase
{
    public function testAMessageKnowsFiveVariables(): void
    {
        $placeholders = array_map(static fn (MessageVariable $variable): string => $variable->placeholder(), MessageVariable::cases());

        $this->assertSame(['{title}', '{firstName}', '{lastName}', '{organization}', '{jobTitle}'], $placeholders);
    }
}
