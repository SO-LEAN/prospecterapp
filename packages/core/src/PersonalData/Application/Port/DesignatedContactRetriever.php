<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonResemblanceKey;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;

interface DesignatedContactRetriever
{
    public function withReference(AccountId $accountId, ExternalReference $reference): ?PersonId;

    public function withEmail(AccountId $accountId, Email $email): ?PersonId;

    /**
     * @param list<Email> $emails
     *
     * @return array<string, PersonId> keyed by the email; an email no contact has is absent
     */
    public function withEmails(AccountId $accountId, array $emails): array;

    /**
     * Several contacts may share it.
     *
     * @return list<PersonId>
     */
    public function withPhoneNumber(AccountId $accountId, PhoneNumber $phoneNumber): array;

    /**
     * @return list<PersonId>
     */
    public function resembling(AccountId $accountId, PersonResemblanceKey $key): array;
}
