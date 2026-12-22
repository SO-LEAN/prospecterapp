<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Domain\Model\Temperature;

/**
 * A contact is hot while an opportunity still open names them as its interlocutor. Otherwise the last conversation
 * with them tells, and a contact without one has no temperature.
 */
final readonly class ContactsTemperatures
{
    private const int WARMEST_FIRST = 1;
    private const int COLDEST_FIRST = -1;
    private const int AS_GIVEN = 0;

    /**
     * @param array<string, \DateTimeImmutable|null> $lastConversations                by person id, in the order asked
     * @param list<string>                           $interlocutorsOfOpenOpportunities person ids
     */
    public function __construct(
        public array $lastConversations,
        public array $interlocutorsOfOpenOpportunities,
    ) {
    }

    /**
     * @return array<string, string> a value of `Temperature` by person id, in the order asked
     */
    public function at(\DateTimeImmutable $asOf): array
    {
        return array_map(static fn (Temperature $temperature): string => $temperature->value, $this->temperaturesAt($asOf));
    }

    /**
     * @param list<string> $kept values of `Temperature`, none keeps every contact
     *
     * @return list<string> person ids, a tie in the order asked
     */
    public function warmestFirstAt(\DateTimeImmutable $asOf, array $kept): array
    {
        return $this->rankedAt($asOf, $kept, self::WARMEST_FIRST);
    }

    /**
     * @param list<string> $kept values of `Temperature`, none keeps every contact
     *
     * @return list<string> person ids, a tie in the order asked
     */
    public function coldestFirstAt(\DateTimeImmutable $asOf, array $kept): array
    {
        return $this->rankedAt($asOf, $kept, self::COLDEST_FIRST);
    }

    /**
     * @param list<string> $kept values of `Temperature`, none keeps every contact
     *
     * @return list<string> person ids, in the order asked
     */
    public function keptAt(\DateTimeImmutable $asOf, array $kept): array
    {
        return $this->rankedAt($asOf, $kept, self::AS_GIVEN);
    }

    /**
     * @return array<string, Temperature>
     */
    private function temperaturesAt(\DateTimeImmutable $asOf): array
    {
        $temperatures = [];
        foreach ($this->lastConversations as $personId => $lastConversation) {
            $temperatures[(string) $personId] = Temperature::of(in_array((string) $personId, $this->interlocutorsOfOpenOpportunities, true), $lastConversation, $asOf);
        }

        return $temperatures;
    }

    /**
     * @param list<string> $kept
     *
     * @return list<string>
     */
    private function rankedAt(\DateTimeImmutable $asOf, array $kept, int $direction): array
    {
        $temperatures = $this->temperaturesAt($asOf);
        if ([] !== $kept) {
            $temperatures = array_filter($temperatures, static fn (Temperature $temperature): bool => in_array($temperature->value, $kept, true));
        }
        uasort($temperatures, static fn (Temperature $one, Temperature $other): int => $direction * ($one->coldness() <=> $other->coldness()));

        return array_map(strval(...), array_keys($temperatures));
    }
}
