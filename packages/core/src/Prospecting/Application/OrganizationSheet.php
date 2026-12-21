<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\SharedKernel\Application\Response\ExternalLink;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

/**
 * An account's organization as its sheet shows it. It says what the organization's state offers now, whether an AI
 * created it, and where the account stands with it: without a follow-up yet, it was never contacted and has no
 * temperature.
 */
final readonly class OrganizationSheet
{
    /**
     * @param list<ExternalLink>      $links              its links to outside tools
     * @param list<string>            $contactIds         the people prospected in it, to read in PersonalData
     * @param list<string>            $possibleIntents    the names of the intents its state offers now, such as Relocate or RemoveLogo
     * @param list<PossibleDuplicate> $possibleDuplicates the account's organizations it may be a duplicate of
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public string $createdBy,
        public ?string $corporateName,
        public ?string $form,
        public ?string $type,
        public string $fullName,
        public ?string $siret,
        public ?string $email,
        public ?string $phoneNumber,
        public ?string $language,
        public array $links,
        public ?string $website,
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        public ?float $longitude,
        public ?float $latitude,
        public ?string $municipalityCode,
        public ?string $observations,
        public ?FileResponse $logo,
        public ?string $holdingId,
        public array $contactIds,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
        public array $possibleIntents,
        public array $possibleDuplicates,
        public bool $createdByAnAI = false,
        public ?FollowUpSheet $followUp = null,
    ) {
    }

    /**
     * @return string a value of `ProspectingStatus`
     */
    #[\NoDiscard]
    public function prospectingStatus(): string
    {
        return $this->followUp?->prospectingStatus() ?? ProspectingStatus::NeverContacted->value;
    }

    /**
     * @return string a value of `Temperature`, how warm the relation is at the moment of reading
     */
    #[\NoDiscard]
    public function temperatureAt(\DateTimeImmutable $at): string
    {
        return $this->followUp?->temperatureAt($at) ?? Temperature::None->value;
    }
}
