<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;

final readonly class ContactCard
{
    public ExternalReferences $references;

    public function __construct(
        public PersonName $name = new PersonName(),
        public ContactDetails $contactDetails = new ContactDetails(),
        public Title $title = Title::X,
        public ?string $jobTitle = null,
        ?ExternalReferences $references = null,
    ) {
        $this->references = $references ?? ExternalReferences::none();
    }
}
