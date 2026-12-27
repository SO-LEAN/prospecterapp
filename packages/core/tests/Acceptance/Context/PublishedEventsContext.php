<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStarted;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * Every intention records its event, even when no context reads it yet (ADR 0043, 0228, 0231). The scenarios check it
 * on the events the gestures publish (docs/architecture/tests.md): each event's kind, account, member or nobody, the
 * person or the people it is about, the tags it names, the reason it gives, and its moment.
 */
final class PublishedEventsContext implements Context
{
    use SharesTheScenario;

    private const string NOBODY = 'personne';
    private const string ME = 'moi';
    private const string MY_ACCOUNT = 'mon compte';

    #[Then('les événements publiés comprennent :')]
    public function thePublishedEventsInclude(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $expected) {
            $this->expectPublished($expected);
        }
    }

    #[Then('l\'événement « :event » n\'est publié qu\'une fois')]
    public function theEventIsPublishedOnce(string $event): void
    {
        Expect::same(1, count($this->publishedOfKind($event)));
    }

    /**
     * Every event about the organization, oldest first, by kind and separated by commas.
     */
    #[Then('les événements de :name sont :events')]
    public function theEventsOfTheOrganizationAre(string $name, string $events): void
    {
        $organizationId = $this->scenario->idOf($name);
        $about = array_filter($this->application->events->published(DomainEvent::class), static fn (DomainEvent $event): bool => $event->subject()->value === $organizationId);

        Expect::same($events, implode(', ', array_map(static fn (DomainEvent $event): string => new \ReflectionClass($event)->getShortName(), $about)));
    }

    #[Then('l\'événement « ProspectingStarted » de :name nomme la holding :holding')]
    public function theStartNamesTheHolding(string $name, string $holding): void
    {
        $organizationId = $this->scenario->idOf($name);
        $started = array_find($this->application->events->published(ProspectingStarted::class), static fn (ProspectingStarted $event): bool => $event->organization->value === $organizationId);

        Expect::same($this->scenario->idOf($holding), Expect::present($started, sprintf('"%s" was not started', $name))->holding?->value);
    }

    #[Then('aucun événement « :event » n\'est publié')]
    public function noEventIsPublished(string $event): void
    {
        Expect::same(0, count($this->publishedOfKind($event)));
    }

    /**
     * @param array<string, string> $expected
     */
    private function expectPublished(array $expected): void
    {
        $expected['moment'] = Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment($expected['moment']));
        $published = array_map(
            fn (DomainEvent $event): array => array_intersect_key($this->described($event), $expected),
            $this->publishedOfKind($expected['événement']),
        );

        Expect::that(in_array($expected, $published, true), sprintf("Expected among the published events:\n%s\nPublished:\n%s", json_encode($expected, JSON_UNESCAPED_UNICODE), json_encode($published, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)));
    }

    /**
     * @return list<DomainEvent>
     */
    private function publishedOfKind(string $kind): array
    {
        return array_values(array_filter($this->application->events->published(DomainEvent::class), static fn (DomainEvent $event): bool => new \ReflectionClass($event)->getShortName() === $kind));
    }

    /**
     * @return array<string, string>
     */
    private function described(DomainEvent $event): array
    {
        return [
            'événement' => new \ReflectionClass($event)->getShortName(),
            'compte' => $this->nameOf($event->accountId),
            'membre' => $this->memberNamed($event->by),
            'personne' => $this->personOf($event),
            'tags' => $this->tagsOf($event),
            'personnes' => $this->peopleOf($event),
            'raison' => $this->reasonOf($event),
            'moment' => Vocabulary::describeFrenchMoment($event->occurredAt),
        ];
    }

    /**
     * The account by its name in the scenario, or "mon compte" for the account that the scenario opened for me.
     */
    private function nameOf(Uuid $id): string
    {
        try {
            return $this->scenario->nameOf($id);
        } catch (\LogicException) {
            return $this->scenario->me()->accountId()->equals($id) ? self::MY_ACCOUNT : $id->value;
        }
    }

    private function memberNamed(?MemberId $by): string
    {
        if (null === $by) {
            return self::NOBODY;
        }

        try {
            return $this->scenario->nameOfMember($by);
        } catch (\LogicException) {
            return $by->value === $this->application->signedIn() ? self::ME : $by->value;
        }
    }

    /**
     * The tags an event names, in their order.
     */
    private function tagsOf(DomainEvent $event): string
    {
        $tags = property_exists($event, 'tags') && is_array($event->tags) ? $event->tags : [];

        return implode(', ', array_filter($tags, is_string(...)));
    }

    /**
     * The people an event names among its contacts, in their order.
     */
    private function peopleOf(DomainEvent $event): string
    {
        $contacts = property_exists($event, 'contacts') && is_array($event->contacts) ? $event->contacts : [];

        return implode(', ', array_map($this->personNamed(...), array_filter($contacts, static fn (mixed $contact): bool => $contact instanceof Uuid)));
    }

    /**
     * The reason an event gives, such as a refusal's (ADR 0242).
     */
    private function reasonOf(DomainEvent $event): string
    {
        return property_exists($event, 'reason') && is_string($event->reason) ? $event->reason : '';
    }

    /**
     * The person an event is about: the contact it names, or else its subject.
     */
    private function personOf(DomainEvent $event): string
    {
        return $this->personNamed(property_exists($event, 'contact') && $event->contact instanceof Uuid ? $event->contact : $event->subject());
    }

    private function personNamed(Uuid $person): string
    {
        try {
            return $this->scenario->nameOfPerson($person);
        } catch (\LogicException) {
            return self::NOBODY;
        }
    }
}
