<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class Candidate
{
    public function __construct(
        public ContactId $contact,
        public ContactTags $tags,
        private Addressee $addressee,
    ) {
    }

    #[\NoDiscard]
    public function name(): string
    {
        return $this->addressee->name();
    }
}
