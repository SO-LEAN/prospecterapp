<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * A contact of PersonalData, an opportunity's interlocutor (ADR 0197).
 */
final readonly class ContactId extends Uuid
{
}
