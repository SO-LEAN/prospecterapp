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
}
