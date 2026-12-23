<?php

declare(strict_types=1);

namespace App\PersonalData\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Typed;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Application\PossibleDuplicate;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonIntent;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Model\Reading;
use Prospecter\Core\PersonalData\Domain\Rule\Masking;
use Prospecter\Core\PersonalData\Domain\Rule\PersonPossibilities;
use Prospecter\Core\PersonalData\Domain\Rule\PersonReading;
use Prospecter\Core\SharedKernel\Application\Response\ExternalLink;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class PersonCards
{
    public static function isReachableBy(Reader $reader, mixed $document): bool
    {
        return PersonReading::isReachableBy($reader, new AccountId(Typed::string(Typed::document($document)['accountId'])));
    }

    /**
     * @param list<PossibleDuplicate> $possibleDuplicates
     */
    public static function of(mixed $document, Reader $reader, array $possibleDuplicates = []): PersonCard
    {
        $document = Typed::document($document);
        $id = new PersonId(Typed::string($document['id']));
        $purpose = Purpose::from(Typed::string($document['purpose']));
        $masked = Reading::Masked === PersonReading::by($reader, $id);
        $emailMasked = Reading::Masked === PersonReading::ofTheEmail($reader, $id, $purpose);
        $name = Typed::document($document['name']);
        $firstName = Typed::stringOrNull($name['firstName'] ?? null);
        $lastName = Typed::stringOrNull($name['lastName'] ?? null);
        $jobTitle = Typed::stringOrNull($document['jobTitle']);
        $contact = Documents::contactDetailsOf($document['contactDetails']);
        $references = PersonDocument::referencesOf($document);
        $possibleIntents = PersonPossibilities::given($reader, $id, new AccountId(Typed::string($document['accountId'])), $purpose);

        return new PersonCard(
            id: $id->value,
            masked: $masked,
            firstName: $firstName,
            lastName: $lastName,
            title: PersonDocument::titleOf($document)->value,
            jobTitle: $masked ? Masking::jobTitle($jobTitle) : $jobTitle,
            email: $emailMasked ? Masking::email($contact->email?->value) : $contact->email?->value,
            phoneNumber: $masked ? Masking::phoneNumber($contact->phoneNumber) : $contact->phoneNumber?->international(),
            language: $contact->language,
            links: $masked ? array_map(ExternalLink::masked(...), Masking::references($references)) : ExternalLink::allOf($references),
            possibleDuplicates: $possibleDuplicates,
            picture: $masked ? null : FileResponse::orNone(Documents::fileOf($document['picture'])),
            possibleIntents: array_map(static fn (PersonIntent $intent): string => $intent->name, $possibleIntents),
            createdAt: Documents::momentOf(Typed::string($document['createdAt'])),
            modifiedAt: Documents::momentOf(Typed::string($document['modifiedAt'])),
            createdByAnAI: Origin::Ai === Documents::originOf($document),
        );
    }
}
