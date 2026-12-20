<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact;

use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Contract\Service\NameContacts\ContactNameResponse;
use Prospecter\Core\SharedKernel\Domain\Contact\InvalidPhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;

/**
 * The persons a reader reaches among the ids asked. Each one comes as a card, unmasked or masked, as the reader reads
 * it. A masked card gives neither its e-mail nor its phone.
 */
final readonly class ReachedPersons
{
    /**
     * @param list<PersonCard> $cards
     */
    public function __construct(public array $cards)
    {
    }

    /**
     * @return list<ContactNameResponse>
     */
    public function names(): array
    {
        return array_map(self::nameOf(...), $this->cards);
    }

    /**
     * @return array<string, ?string> the e-mail of each card read unmasked, by person id
     */
    public function emailsInClear(): array
    {
        $inClear = array_filter($this->cards, static fn (PersonCard $card): bool => !$card->masked);

        return array_column(array_map(static fn (PersonCard $card): array => [$card->id, $card->email], $inClear), 1, 0);
    }

    private static function nameOf(PersonCard $card): ContactNameResponse
    {
        return new ContactNameResponse(
            $card->id,
            $card->firstName,
            $card->lastName,
            $card->title,
            $card->jobTitle,
            $card->masked ? null : $card->email,
            $card->masked ? null : self::e164Of($card->phoneNumber),
        );
    }

    /**
     * A number kept before numbers were checked may be one that nobody can dial. Such a number counts as none.
     */
    private static function e164Of(?string $phoneNumber): ?string
    {
        try {
            return PhoneNumber::orNone($phoneNumber)?->value;
        } catch (InvalidPhoneNumber) {
            return null;
        }
    }
}
