<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\SharedKernel\Application\Response\ExternalLink;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class OrganizationSheet
{
    /**
     * @param list<ExternalLink>      $links
     * @param list<string>            $contactIds
     * @param list<string>            $possibleIntents    the names of its `OrganizationIntent`s
     * @param list<PossibleDuplicate> $possibleDuplicates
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
     * @return string a `ProspectingStatus` value
     */
    #[\NoDiscard]
    public function prospectingStatus(): string
    {
        return $this->followUp?->prospectingStatus() ?? ProspectingStatus::NeverContacted->value;
    }

    /**
     * @return string a `Temperature` value
     */
    #[\NoDiscard]
    public function temperatureAt(\DateTimeImmutable $at): string
    {
        return $this->followUp?->temperatureAt($at) ?? Temperature::None->value;
    }
}
