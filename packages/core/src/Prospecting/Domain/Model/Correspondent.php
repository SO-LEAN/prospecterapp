<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

abstract readonly class Correspondent
{
    /**
     * @param list<OrganizationId> $keptFor
     */
    protected function __construct(
        public ContactId|OrganizationId $identity,
        public ?ContactId $contact,
        public array $keptFor,
    ) {
    }

    public function ensureToHandle(): void
    {
    }

    public function campaign(): ?CampaignId
    {
        return null;
    }
}
