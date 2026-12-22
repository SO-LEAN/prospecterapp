<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts;

use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * How the contacts' list is ordered and which contacts it keeps. From the coldest, the contacts without a conversation
 * come first and the hot ones last; from the warmest, the other way round. The list keeps the contacts with the
 * temperatures asked, all of them without any, and may leave out those another member holds.
 */
final readonly class ContactArrangement
{
    private const array COLDEST_FIRST = [Temperature::None, Temperature::Cold, Temperature::Cool, Temperature::Mild, Temperature::Warm, Temperature::Hot];

    /**
     * @param list<Temperature> $temperatures
     */
    public function __construct(
        private string $order,
        private array $temperatures,
        private \DateTimeImmutable $asOf,
        private ?MemberId $leavingOutThoseOthersHold = null,
    ) {
    }

    /**
     * @return list<ContactRange> in the order the list reads them
     */
    public function ranges(): array
    {
        if (ContactRange::COLDEST !== $this->order && ContactRange::WARMEST !== $this->order) {
            return [new ContactRange(ContactRange::NEWEST)];
        }

        $temperatures = array_values(array_filter(self::COLDEST_FIRST, fn (Temperature $temperature): bool => [] === $this->temperatures || in_array($temperature, $this->temperatures, true)));

        return array_map(
            fn (Temperature $temperature): ContactRange => new ContactRange($this->order, $temperature, $temperature->conversationsAt($this->asOf)),
            ContactRange::WARMEST === $this->order ? array_reverse($temperatures) : $temperatures,
        );
    }

    public function keeps(ListedContact $contact): bool
    {
        $temperatureKept = [] === $this->temperatures || in_array($contact->temperatureAt($this->asOf), $this->temperatures, true);

        return $temperatureKept && !(null !== $this->leavingOutThoseOthersHold && $contact->isHeldByAnotherThan($this->leavingOutThoseOthersHold));
    }

    /**
     * @return int|null the position among the ranges of the one that holds the contact, none outside them
     */
    public function rangeOf(ListedContact $contact): ?int
    {
        return array_find_key($this->ranges(), static fn (ContactRange $range): bool => $range->holds($contact));
    }

    /**
     * @param list<ListedContact> $contacts
     *
     * @return list<ListedContact> those the ranges hold, in the order they read them
     */
    public function sorted(array $contacts): array
    {
        $ranges = $this->ranges();
        $held = array_values(array_filter($contacts, fn (ListedContact $contact): bool => null !== $this->rangeOf($contact)));
        usort($held, fn (ListedContact $one, ListedContact $other): int => ($this->rangeOf($one) <=> $this->rangeOf($other)) ?: $ranges[(int) $this->rangeOf($one)]->compare($one, $other));

        return $held;
    }
}
