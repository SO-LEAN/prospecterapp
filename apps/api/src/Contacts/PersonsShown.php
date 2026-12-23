<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\HolderResource;
use App\Exchanges\Resource\AuthorResource;
use App\PersonalData\Resource\PersonNameResource;
use Prospecter\Core\PersonalData\Application\PersonCard;

final readonly class PersonsShown
{
    /**
     * @param array<string, PersonCard> $contacts by person id
     * @param array<string, PersonCard> $members  by member id
     */
    public function __construct(
        public array $contacts = [],
        public array $members = [],
    ) {
    }

    public function contact(string $id): ?PersonCard
    {
        return $this->contacts[$id] ?? null;
    }

    public function nameOfContact(string $id): PersonNameResource
    {
        return self::nameOf($this->contact($id));
    }

    /**
     * A member no longer known has neither a name nor an e-mail.
     */
    public function author(string $memberId): AuthorResource
    {
        $member = $this->members[$memberId] ?? null;

        return new AuthorResource(self::nameOf($member), $member?->email);
    }

    /**
     * A member no longer known has neither a name nor an e-mail.
     */
    public function holder(string $memberId): HolderResource
    {
        $member = $this->members[$memberId] ?? null;

        return new HolderResource(self::nameOf($member), $member?->email);
    }

    private static function nameOf(?PersonCard $person): PersonNameResource
    {
        return new PersonNameResource($person?->firstName, $person?->lastName);
    }
}
