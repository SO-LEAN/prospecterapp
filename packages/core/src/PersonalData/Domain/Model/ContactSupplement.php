<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

use Prospecter\Core\PersonalData\Domain\Exception\InvalidTitle;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\InvalidEmail;
use Prospecter\Core\SharedKernel\Domain\Contact\InvalidPhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\NotAWebAddress;
use Prospecter\Core\SharedKernel\Domain\Link\ReferenceOfAnotherKind;
use Prospecter\Core\SharedKernel\Domain\Link\UnrecognizedPage;

final readonly class ContactSupplement
{
    /**
     * @param list<ExternalReference> $links
     */
    public function __construct(
        public Title $title = Title::X,
        public ?string $jobTitle = null,
        public ?Email $email = null,
        public ?PhoneNumber $phoneNumber = null,
        public array $links = [],
    ) {
    }

    /**
     * @param list<string> $links the addresses
     *
     * @throws InvalidTitle|InvalidEmail|InvalidPhoneNumber|NotAWebAddress|ReferenceOfAnotherKind|UnrecognizedPage
     */
    // @phpstan-ignore prospecter.parameters (a value object listing its fields, as its constructor does)
    public static function given(string $title, ?string $jobTitle, ?string $email, ?string $phoneNumber, array $links): self
    {
        return new self(
            Title::of($title),
            $jobTitle,
            Email::orNone($email),
            PhoneNumber::orNone($phoneNumber),
            array_map(static fn (string $address): ExternalReference => ExternalReference::designating($address, Designated::Person), $links),
        );
    }
}
