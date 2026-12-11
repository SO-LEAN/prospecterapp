<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\KeptContactsFound;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundBy;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundByService;
use Prospecter\Core\Prospecting\Application\Port\FoundContactRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The API's anticorruption layer, in the scenarios (ADR 0045, 0089, 0217). PersonalData says which contacts the member
 * finds by their name.
 */
final readonly class PersonalDataFoundContacts implements FoundContactRetriever
{
    public function __construct(private WhichContactsAreFoundByService $whichContactsAreFoundByService)
    {
    }

    public function foundBy(MemberId $reader, string $search): array
    {
        $kept = new KeptContactsFound();
        ($this->whichContactsAreFoundByService)(new WhichContactsAreFoundBy($reader->value, $search), $kept);

        return array_map(static fn (string $id): ContactId => new ContactId($id), $kept->contactIds);
    }
}
