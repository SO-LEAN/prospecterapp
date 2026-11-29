<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Location\Location;

/**
 * What an organization starts with when the account starts prospecting it: what the prospector knows about it, where the
 * geocoder places its address, and the holding it belongs to.
 */
final readonly class StartingPoint
{
    public function __construct(
        public LegalIdentity $legalIdentity,
        public ContactDetails $contactDetails,
        public ?WebPresence $web = null,
        public ?Address $address = null,
        public ?Location $location = null,
        public ?string $observations = null,
        public ?Organization $holding = null,
    ) {
    }
}
