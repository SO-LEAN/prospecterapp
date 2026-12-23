<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Service;

use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;

final readonly class EmailUniqueness
{
    public function __construct(private PersonRepository $persons)
    {
    }

    /**
     * @throws EmailAlreadyUsed
     */
    public function ensureAvailableFor(Person $person): void
    {
        $email = $person->contactDetails()->email;

        if (null !== $email && $this->persons->isEmailUsed($person->accountId(), $person->purpose(), $email, except: $person->id())) {
            throw EmailAlreadyUsed::byAnother();
        }
    }
}
