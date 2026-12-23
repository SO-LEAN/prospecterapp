<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges\ViewOverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Exchange\EraseExchangeOfContactLeftUnattached\EraseExchangeOfContactLeftUnattached;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangeOfAttachedContact\KeepExchangeOfAttachedContact;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangeOfForgottenContact\KeepExchangeOfForgottenContact;
use Prospecter\Core\Prospecting\Application\Exchange\LogExchange\LogExchange;
use Prospecter\Core\Prospecting\Application\Exchange\LogOrganizationExchange\LogOrganizationExchange;
use Prospecter\Core\Prospecting\Application\Exchange\PlanExchange\PlanExchange;
use Prospecter\Core\Prospecting\Application\Exchange\PlanOrganizationExchange\PlanOrganizationExchange;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ProposeMeetingPlace;
use Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchange\StopKeepingExchange;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewExchangesToRedact\ViewExchangesToRedact;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationTimeline\ViewOrganizationTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationUpcomingExchanges\ViewOrganizationUpcomingExchanges;
use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents\ViewTimelineIntents;
use Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges\ViewUpcomingExchanges;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryPrivateStorage;
use Tests\Core\Double\StateOf;

/**
 * The exchanges with contacts and with organizations, logged or planned, and read in their timelines. A timeline
 * is named after its contact or its organization. It keeps the upcoming exchanges apart from the past ones.
 */
final class ExchangeContext implements Context
{
    use SharesTheScenario;
    use DescribesInterlocutors;

    public const string ANY_EXCHANGE = 'un appel|un SMS|un e-mail|un message LinkedIn|un message Malt|un rendez-vous';
    private const string ANY_PLANNED = self::ANY_EXCHANGE.'|une visio';

    private ?string $lastNoted = null;
    private string $lastNotedWith = '';
    private ?Timeline $timeline = null;
    private ?ContactMeetingPlace $proposedPlace = null;
    /** @var list<string> */
    private array $notedWithTheOrganization = [];
    /** @var list<string> the exchanges with a contact the scenario arranged, oldest first */
    private array $arranged = [];
    private ?InMemoryDatabase $databaseBeforeDeliveredAgain = null;
    private ?InMemoryPrivateStorage $privateStorageBeforeDeliveredAgain = null;
    private string $timelineOf = '';
    private ?OverlappingExchanges $overlapping = null;

    /** @var array{\DateTimeImmutable, ?int} the slot looked at, by its start and its duration in minutes */
    private array $overlappingSlot;

    /**
     * @var list<string>|null
     */
    private ?array $timelineIntents = null;

    #[Given('/^(?:j\'ai noté|je note) (?<exchange>'.self::ANY_EXCHANGE.') (?<direction>reçu|envoyé) (?:à|de) "(?<contact>[^"]+)"(?: le (?<day>\S+) à (?<time>\S+))?(?<missed> qui n\'a pas abouti)?$/')]
    public function iLogAnExchange(string $exchange, string $direction, string $contact, string $day = '', string $time = '', string $missed = ''): void
    {
        $occurredAt = '' === $day ? $this->application->now() : Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time));
        $this->note($contact, Vocabulary::channelOfAnExchange($exchange), Vocabulary::direction($direction), $occurredAt, null, '' !== $missed);
    }

    #[When('je note un échange avec :contact :')]
    public function iLogAnExchangeWith(string $contact, TableNode $table): void
    {
        $values = Vocabulary::rows($table);
        $this->note($contact, Vocabulary::channel($values['canal']), Vocabulary::direction($values['sens']), Vocabulary::frenchMoment($values['moment']), $values['texte'] ?? null, false);
    }

    #[Given('/^(?:j\'ai noté|je note) (?<exchange>'.self::ANY_EXCHANGE.') (?<direction>reçu|envoyé) (?:à|de) "(?<organization>[^"]+)" elle-même(?: le (?<day>\S+) à (?<time>\S+))?$/')]
    public function iLogAnExchangeWithTheOrganization(string $exchange, string $direction, string $organization, string $day = '', string $time = ''): void
    {
        $occurredAt = '' === $day ? $this->application->now() : Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time));
        $this->noteFrom($organization, null, Vocabulary::channelOfAnExchange($exchange), Vocabulary::direction($direction), $occurredAt);
    }

    #[When('/^je note depuis "(?<organization>[^"]+)" (?<exchange>'.self::ANY_EXCHANGE.') (?<direction>reçu|envoyé) (?:à|de) "(?<contact>[^"]+)"$/')]
    public function iNoteFromTheOrganization(string $organization, string $exchange, string $direction, string $contact): void
    {
        $this->noteFrom($organization, $this->scenario->personIdOf($contact), Vocabulary::channelOfAnExchange($exchange), Vocabulary::direction($direction), $this->application->now());
    }

    #[Given('/^j\'ai noté (?<exchange>'.self::ANY_EXCHANGE.') avec "(?<contact>[^"]+)", gardé pour (?<organizations>.+?)(?: seulement)?$/')]
    public function iNotedAnExchangeKeptFor(string $exchange, string $contact, string $organizations): void
    {
        preg_match_all('/"([^"]+)"/', $organizations, $names);
        $keptFor = array_map(fn (string $name): OrganizationId => $this->scenario->organizationNamed($name)->id(), $names[1]);
        $this->arrange($contact, $keptFor, new ExchangeFacts(Channel::from(Vocabulary::channelOfAnExchange($exchange)), Direction::Inbound, $this->application->now()));
    }

    #[Given('j\'ai noté :count échanges avec :contact')]
    public function iNotedManyExchanges(int $count, string $contact): void
    {
        $keptFor = array_map(static fn (Organization $organization): OrganizationId => $organization->id(), $this->application->organizations->withContacts([$this->scenario->contactIdOf($contact)], $this->scenario->meAsProspector()->accountId));

        foreach (range(1, $count) as $minutesAgo) {
            $this->arrange($contact, $keptFor, new ExchangeFacts(Channel::Sms, Direction::Inbound, $this->application->now()->modify(sprintf('-%d minutes', $minutesAgo))));
        }
    }

    #[Given('j\'ai noté :count échanges avec :organization elle-même')]
    public function iNotedManyExchangesWithTheOrganization(int $count, string $organization): void
    {
        $prospect = $this->scenario->organizationNamed($organization);

        foreach (range(1, $count) as $minutesAgo) {
            $facts = new ExchangeFacts(Channel::Call, Direction::Inbound, $this->application->now()->modify(sprintf('-%d minutes', $minutesAgo)));
            $id = $this->application->newIdentity();
            $gesture = new Gesture($prospect->accountId(), $this->scenario->meAsProspector()->id, $this->application->now());
            $this->application->exchanges->save(Exchange::noted($gesture, new ExchangeId($id), new OrganizationCorrespondent($prospect->id()), Noting::of($facts, ExchangeStatus::Done)));
            $this->notedWithTheOrganization[] = $id;
        }
    }

    #[Given('/^(?<done>j\'ai planifié|je planifie) (?<exchange>'.self::ANY_PLANNED.') avec "(?<interlocutor>[^"]+)" le (?<day>\S+) à (?<time>\S+)(?: pour (?<duration>.+?))?(?: au (?<venue>lieu|lien) "(?<where>[^"]*)")?(?:, sans lien)?(?<meet>, en demandant un lien Meet)?(?: avec le texte "(?<agenda>[^"]*)")?$/')]
    public function iPlanAnExchange(string $done, string $exchange, string $interlocutor, string $day, string $time, string $duration = '', string $venue = '', string $where = '', string $meet = '', string $agenda = ''): void
    {
        $minutes = '' === $duration ? null : Vocabulary::minutes($duration);
        $this->plan($this->application->signedIn(), $interlocutor, $interlocutor, Vocabulary::channelOfAnExchange($exchange), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), $minutes, 'lieu' === $venue ? $where : null, 'lien' === $venue ? $where : null, '' === $agenda ? null : $agenda, '' !== $meet);

        if ('j\'ai planifié' === $done) {
            $this->expectPlanned();
        }
    }

    #[When('/^je planifie depuis "(?<organization>[^"]+)" (?<exchange>'.self::ANY_PLANNED.') avec "(?<contact>[^"]+)" le (?<day>\S+) à (?<time>\S+)(?:, sans lien)?(?<meet>, en demandant un lien Meet)?$/')]
    public function iPlanFromTheOrganization(string $organization, string $exchange, string $contact, string $day, string $time, string $meet = ''): void
    {
        $this->plan($this->application->signedIn(), $organization, $contact, Vocabulary::channelOfAnExchange($exchange), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), null, linkRequested: '' !== $meet);
    }

    #[Given('/^l\'IA a planifié (?<exchange>'.self::ANY_PLANNED.') avec "(?<interlocutor>[^"]+)" le (?<day>\S+) à (?<time>\S+)$/')]
    public function theAIPlannedAnExchange(string $exchange, string $interlocutor, string $day, string $time): void
    {
        $this->plan($this->application->signedIn(), $interlocutor, $interlocutor, Vocabulary::channelOfAnExchange($exchange), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), null, byAnAI: true);
        $this->expectPlanned();
    }

    #[Given('/^l\'IA a planifié depuis "(?<organization>[^"]+)" (?<exchange>'.self::ANY_PLANNED.') avec "(?<contact>[^"]+)" le (?<day>\S+) à (?<time>\S+)$/')]
    public function theAIPlannedFromTheOrganization(string $organization, string $exchange, string $contact, string $day, string $time): void
    {
        $this->plan($this->application->signedIn(), $organization, $contact, Vocabulary::channelOfAnExchange($exchange), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), null, byAnAI: true);
        $this->expectPlanned();
    }

    #[Given('/^"(?<member>[^"]+)" a planifié (?<exchange>'.self::ANY_PLANNED.') avec "(?<contact>[^"]+)" le (?<day>\S+) à (?<time>\S+)$/')]
    public function aMemberPlannedAnExchange(string $member, string $exchange, string $contact, string $day, string $time): void
    {
        $this->plan($this->scenario->memberIdOf($member)->value, $contact, $contact, Vocabulary::channelOfAnExchange($exchange), Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time)), null);
        $this->expectPlanned();
    }

    #[When('je commence à planifier un rendez-vous avec :contact')]
    public function iStartPlanningAMeeting(string $contact): void
    {
        $this->proposedPlace = $this->application->proposeMeetingPlace(new ProposeMeetingPlace($this->application->signedIn(), $this->scenario->personIdOf($contact)));
    }

    /**
     * The address is written on one line, as the screen proposes it.
     */
    #[Then('le lieu proposé est :place')]
    public function theProposedPlaceIs(string $place): void
    {
        $proposedPlace = Expect::present($this->proposedPlace, sprintf('A place was expected to be proposed, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same($place, implode(', ', array_filter([$proposedPlace->street, trim(sprintf('%s %s', $proposedPlace->postalCode, $proposedPlace->city)), $proposedPlace->country])));
    }

    #[Then('aucun lieu n\'est proposé')]
    public function noPlaceIsProposed(): void
    {
        $proposedPlace = Expect::present($this->proposedPlace, sprintf('No place was expected, without a refusal, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same([null, null, null, null], [$proposedPlace->street, $proposedPlace->postalCode, $proposedPlace->city, $proposedPlace->country]);
    }

    #[Then('les échanges à venir de :name sont, du plus proche au plus lointain :')]
    public function theUpcomingExchangesAre(string $name, TableNode $table): void
    {
        $columns = array_flip($table->getRow(0));

        Expect::same($table->getColumnsHash(), array_map(fn (ExchangeInTimeline $exchange): array => array_replace($columns, array_intersect_key($this->describe($exchange, $name), $columns)), $this->upcomingOf($name)));
    }

    #[Then('les échanges à venir de :name proposent de la rejoindre à :link')]
    public function theUpcomingExchangesOfferToJoin(string $name, string $link): void
    {
        $this->expectPlanned();

        Expect::same([$link], array_map(static fn (ExchangeInTimeline $exchange): ?string => $exchange->link, array_values(array_filter($this->upcomingOf($name), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->lastNoted))));
    }

    #[Then('cet échange n\'est pas dans ses échanges passés')]
    public function theExchangeIsNotAmongThePastOnes(): void
    {
        $this->expectPlanned();

        Expect::that(!array_any($this->timelineOfNow($this->lastNotedWith), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->lastNoted), 'The planned exchange is among the past ones');
    }

    #[Then('il est dans les échanges à venir de :name')]
    public function itIsAmongTheUpcomingExchangesOf(string $name): void
    {
        $this->expectPlanned();

        Expect::that(array_any($this->upcomingOf($name), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->lastNoted), sprintf('The exchange is not among the upcoming ones of %s', $name));
    }

    #[Then('il dure de :start à :end')]
    public function itLastsFrom(string $start, string $end): void
    {
        $planned = Expect::present(array_find($this->upcomingOf($this->lastNotedWith), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->lastNoted), 'The exchange was expected to be upcoming');
        $from = $planned->occurredAt;

        Expect::same([$start, $end], [$from->format('G\hi'), $from->modify(sprintf('+%d minutes', $planned->durationInMinutes))->format('G\hi')]);
    }

    #[Then('j\'en suis le titulaire')]
    public function iHoldIt(): void
    {
        $this->expectPlanned();
        $planned = $this->application->database->exchange((string) $this->lastNoted);

        Expect::same($this->application->signedIn(), null === $planned ? null : StateOf::the($planned)->object('createdBy', MemberId::class)->value);
    }

    #[When('/^je regarde ce qui chevauche le (?<day>\S+) à (?<time>\S+)(?: pour (?<duration>.+))?$/')]
    public function iLookAtWhatOverlaps(string $day, string $time, string $duration = ''): void
    {
        $startsAt = Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time));
        $durationInMinutes = '' === $duration ? null : Vocabulary::minutes($duration);
        $this->overlapping = $this->application->viewOverlappingExchanges(new ViewOverlappingExchanges($this->application->signedIn(), $startsAt, $durationInMinutes));
        $this->overlappingSlot = [$startsAt, $durationInMinutes];
    }

    #[Then('je vois ces échanges qui le chevauchent :')]
    public function iSeeTheseOverlappingExchanges(TableNode $table): void
    {
        $overlapping = Expect::present($this->overlapping, sprintf('The overlapping exchanges were expected, got: %s', $this->application->refusal()?->getMessage()));
        $columns = array_flip($table->getRow(0));

        Expect::same($table->getColumnsHash(), array_map(fn (ExchangeInTimeline $exchange): array => array_replace($columns, array_intersect_key([...$this->describe($exchange, ''), ...$this->shownInterlocutorOf($exchange, $overlapping->interlocutors)], $columns)), $overlapping->overlapping(...$this->overlappingSlot)));
    }

    #[Then('rien ne le chevauche')]
    public function nothingOverlapsIt(): void
    {
        Expect::same([], $this->overlapping?->overlapping(...$this->overlappingSlot));
    }

    #[Then('/^je vois ces échanges qui chevauchent le (?<day>\S+) à (?<time>\S+) pour (?<duration>.+) :$/')]
    public function iSeeTheseExchangesOverlapping(string $day, string $time, string $duration, TableNode $table): void
    {
        $this->iLookAtWhatOverlaps($day, $time, $duration);
        $this->iSeeTheseOverlappingExchanges($table);
    }

    #[Then('/^rien ne chevauche le (?<day>\S+) à (?<time>\S+) pour (?<duration>.+)$/')]
    public function nothingOverlaps(string $day, string $time, string $duration): void
    {
        $this->iLookAtWhatOverlaps($day, $time, $duration);
        $this->nothingOverlapsIt();
    }

    #[When('je consulte la timeline de :name')]
    public function iViewTheTimeline(string $name): void
    {
        $this->timelineOf = $name;
        $this->timeline = $this->viewTimelineOf($name);
        $this->timelineIntents = $this->timeline?->possibleIntentsFor($this->application->signedIn());
    }

    #[When('je consulte les échanges à venir de :name')]
    public function iViewTheUpcomingExchanges(string $name): void
    {
        $this->timelineIntents = $this->viewUpcomingOf($name)?->possibleIntentsFor($this->application->signedIn());
    }

    #[When('je regarde ce que je peux faire de la timeline de :person')]
    public function iLookAtWhatIMayDoWithTheTimeline(string $person): void
    {
        $this->timelineIntents = $this->application->viewTimelineIntents(new ViewTimelineIntents($this->application->signedIn(), $this->scenario->personIdOf($person)));
    }

    #[Then('la timeline de :name est, du plus récent au plus ancien :')]
    public function theTimelineIs(string $name, TableNode $table): void
    {
        $columns = array_flip($table->getRow(0));
        $described = array_map(fn (ExchangeInTimeline $exchange): array => array_replace($columns, array_intersect_key($this->describe($exchange, $name), $columns)), $this->timelineOfNow($name));

        Expect::same($table->getColumnsHash(), $described);
    }

    #[Then('la timeline de :name est vide')]
    public function theTimelineIsEmpty(string $name): void
    {
        Expect::same([], $this->timelineOfNow($name));
    }

    #[Then('/^la timeline de "(?<name>[^"]+)" montre (?:ce|cet) (?:SMS|e-mail|appel|message LinkedIn|rendez-vous)$/')]
    public function theTimelineShowsTheLastNoted(string $name): void
    {
        $lastNoted = Expect::present($this->lastNoted, sprintf('An exchange was expected to be noted, got: %s', $this->application->refusal()?->getMessage()));

        Expect::that(array_any($this->timelineOfNow($name), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $lastNoted), sprintf('The timeline of %s does not show the exchange', $name));
    }

    #[Then('la timeline de :organization le montre avec l\'interlocuteur :interlocutor')]
    public function theTimelineShowsTheLastNotedWith(string $organization, string $interlocutor): void
    {
        $noted = array_find($this->timelineOfNow($organization), fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->lastNoted);

        Expect::same($interlocutor, null === $noted ? null : $this->interlocutorOf($noted, $organization));
    }

    #[Then('/^l\'échange est gardé pour (?<organizations>.+)$/')]
    public function theExchangeIsKeptFor(string $organizations): void
    {
        preg_match_all('/"([^"]+)"/', $organizations, $names);
        $noted = array_find($this->storedTimelineOf($this->lastNotedWith), fn (Exchange $exchange): bool => $exchange->id()->value === $this->lastNoted);

        Expect::same($names[1], array_map($this->scenario->nameOf(...), null === $noted ? [] : StateOf::the($noted)->listOf('keptFor', OrganizationId::class)));
    }

    #[Then('l\'échange avec :contact n\'existe plus')]
    public function theExchangeWithTheContactIsGone(string $contact): void
    {
        Expect::same([], $this->storedTimelineOf($contact));
    }

    #[Then('ses :count échanges sont effacés')]
    public function itsExchangesAreErased(int $count): void
    {
        Expect::same($count, count($this->notedWithTheOrganization));
        Expect::same([], array_filter($this->notedWithTheOrganization, fn (string $id): bool => null !== $this->application->database->exchange($id)));
    }

    #[Then(':count échanges à effacer sont publiés')]
    public function exchangesToEraseArePublished(int $count): void
    {
        Expect::same($count, count($this->application->events->published(ExchangeLeftWithoutOrganization::class)));
    }

    #[When('l\'échange à effacer est publié de nouveau')]
    public function theExchangeToEraseIsPublishedAgain(): void
    {
        $published = $this->application->events->published(ExchangeLeftWithoutOrganization::class);
        $this->databaseBeforeDeliveredAgain = $this->application->database->snapshot();
        $this->privateStorageBeforeDeliveredAgain = clone $this->application->privateStorage;
        $this->application->publishAgain(Expect::present(array_last($published), 'No exchange to erase was published'));
    }

    #[When('la réaction à l\'effacement du contact garde son premier échange noté')]
    public function theReactionToTheErasureKeepsTheFirstExchange(): void
    {
        $this->keepForgottenContactsExchange($this->firstArranged());
    }

    #[When('la réaction à l\'effacement du contact garde un échange effacé depuis')]
    public function theReactionToTheErasureKeepsAnExchangeErasedSince(): void
    {
        $this->keepForgottenContactsExchange($this->application->newIdentity());
    }

    private function keepForgottenContactsExchange(string $exchange): void
    {
        $this->application->dispatch(new KeepExchangeOfForgottenContact($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $exchange, $this->application->now()));
    }

    #[When('la réaction au rattachement à :organization garde son premier échange noté')]
    public function theReactionToTheAttachmentKeepsTheFirstExchange(string $organization): void
    {
        $this->keepAttachedContactsExchange($organization, $this->firstArranged());
    }

    #[When('la réaction au rattachement à :organization garde un échange effacé depuis')]
    public function theReactionToTheAttachmentKeepsAnExchangeErasedSince(string $organization): void
    {
        $this->keepAttachedContactsExchange($organization, $this->application->newIdentity());
    }

    private function keepAttachedContactsExchange(string $organization, string $exchange): void
    {
        $this->application->dispatch(new KeepExchangeOfAttachedContact($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $this->scenario->idOf($organization), $exchange, $this->application->now()));
    }

    #[When('la réaction à l\'effacement sans rattachement efface son premier échange noté')]
    public function theReactionToTheErasureWithoutAttachmentErasesTheFirstExchange(): void
    {
        $this->eraseUnattachedContactsExchange($this->firstArranged());
    }

    #[When('la réaction à l\'effacement sans rattachement efface un échange effacé depuis')]
    public function theReactionToTheErasureWithoutAttachmentErasesAnExchangeErasedSince(): void
    {
        $this->eraseUnattachedContactsExchange($this->application->newIdentity());
    }

    private function eraseUnattachedContactsExchange(string $exchange): void
    {
        $this->application->dispatch(new EraseExchangeOfContactLeftUnattached($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $exchange, $this->application->now()));
    }

    #[Then('seul son premier échange noté est effacé')]
    public function onlyTheFirstExchangeIsErased(): void
    {
        Expect::same([false, true], array_map(fn (string $id): bool => null !== $this->application->database->exchange($id), $this->arranged));
    }

    #[When('la réaction à l\'arrêt de :organization cesse de garder son premier échange noté')]
    public function theReactionToTheStopStopsKeepingTheFirstExchange(string $organization): void
    {
        $this->stopKeepingExchange($organization, $this->firstArranged());
    }

    #[When('la réaction à l\'arrêt de :organization cesse de garder un échange effacé depuis')]
    public function theReactionToTheStopStopsKeepingAnExchangeErasedSince(string $organization): void
    {
        $this->stopKeepingExchange($organization, $this->application->newIdentity());
    }

    private function stopKeepingExchange(string $organization, string $exchange): void
    {
        $this->application->dispatch(new StopKeepingExchange($this->application->signedIn(), $this->scenario->idOf($organization), $exchange, $this->application->now()));
    }

    #[Then('/^son (?<rank>premier|second) échange noté est gardé pour (?<organizations>".+")$/')]
    public function theArrangedExchangeIsKeptFor(string $rank, string $organizations): void
    {
        preg_match_all('/"([^"]+)"/', $organizations, $names);

        Expect::same(array_map($this->scenario->idOf(...), $names[1]), $this->keptForOfArranged('premier' === $rank ? 0 : 1));
    }

    #[Then('son second échange noté n\'est gardé pour aucune organisation')]
    public function theSecondExchangeIsKeptForNone(): void
    {
        Expect::same([], $this->keptForOfArranged(1));
    }

    /**
     * @return list<string>
     */
    private function keptForOfArranged(int $rank): array
    {
        $exchange = Expect::present($this->application->database->exchange(Expect::present($this->arranged[$rank] ?? null, 'Not so many exchanges were arranged')), 'The exchange is gone');

        return array_map(static fn (OrganizationId $organization): string => $organization->value, StateOf::the($exchange)->listOf('keptFor', OrganizationId::class));
    }

    private function firstArranged(): string
    {
        return Expect::present($this->arranged[0] ?? null, 'No exchange was arranged');
    }

    #[Then('seul son premier échange noté est à rendre conforme')]
    public function onlyTheFirstExchangeIsToRedact(): void
    {
        Expect::same([true, false], array_map(fn (string $id): bool => Expect::present($this->application->database->exchange($id), 'The exchange is gone')->isToRedact(), $this->arranged));
    }

    #[Then('rien de plus n\'est écrit')]
    public function nothingMoreIsWritten(): void
    {
        Expect::that($this->application->database == $this->databaseBeforeDeliveredAgain, 'Something more is stored');
        Expect::that($this->application->privateStorage == $this->privateStorageBeforeDeliveredAgain, 'Something more is kept in the private storage');
    }

    #[Then('l\'appel avec :contact est toujours dans sa timeline, gardé pour :organization')]
    public function theCallIsStillKeptFor(string $contact, string $organization): void
    {
        $kept = array_map(fn (Exchange $exchange): array => [StateOf::the($exchange)->object('facts', ExchangeFacts::class)->channel, array_map($this->scenario->nameOf(...), StateOf::the($exchange)->listOf('keptFor', OrganizationId::class))], $this->storedTimelineOf($contact));

        Expect::same([[Channel::Call, [$organization]]], $kept);
    }

    #[Then('je vois les :count plus récents')]
    public function iSeeTheMostRecent(int $count): void
    {
        $timeline = Expect::present($this->timeline, sprintf('A timeline was expected, got: %s', $this->application->refusal()?->getMessage()));
        $mostRecent = array_slice($this->storedTimelineOf($this->timelineOf), 0, $count);

        Expect::same(array_map(static fn (Exchange $exchange): string => $exchange->id()->value, $mostRecent), array_map(static fn (ExchangeInTimeline $exchange): string => $exchange->id, $timeline->exchanges));
    }

    #[Then('la timeline de :organization signale :count échanges à rendre conformes')]
    public function theTimelineCountsTheExchangesToRedact(string $organization, int $count): void
    {
        Expect::same($count, $this->viewTimelineOf($organization)?->toRedact);
    }

    #[When('je consulte les échanges à rendre conformes de :organization')]
    public function iViewTheExchangesToRedact(string $organization): void
    {
        $this->timeline = $this->application->viewExchangesToRedact(new ViewExchangesToRedact($this->application->signedIn(), $this->scenario->idOf($organization)));
    }

    #[Then('les échanges à rendre conformes de :organization sont, du plus récent au plus ancien :')]
    public function theExchangesToRedactAre(string $organization, TableNode $table): void
    {
        $this->iViewTheExchangesToRedact($organization);
        $timeline = Expect::present($this->timeline, sprintf('The exchanges to redact were expected, got: %s', $this->application->refusal()?->getMessage()));
        $columns = array_flip($table->getRow(0));

        Expect::same($table->getColumnsHash(), array_map(fn (ExchangeInTimeline $exchange): array => array_replace($columns, array_intersect_key($this->describe($exchange, $organization), $columns)), $timeline->exchanges));
    }

    #[Then('je peux sur la timeline :')]
    public function iMayOnTheTimeline(TableNode $table): void
    {
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($this->offeredOnTheTimeline()));
    }

    #[Then('/^dans (?<list>la timeline|les échanges à venir) de "(?<name>[^"]+)", je peux sur cet échange :$/')]
    public function iMayOnTheExchangeInTheList(string $list, string $name, TableNode $table): void
    {
        $timeline = 'la timeline' === $list ? $this->viewTimelineOf($name) : $this->viewUpcomingOf($name);
        $timeline = Expect::present($timeline, sprintf('The list was expected, got: %s', $this->application->refusal()?->getMessage()));

        $exchange = Expect::present(array_find($timeline->exchanges, fn (ExchangeInTimeline $exchange): bool => $exchange->id === $this->scenario->theExchange()), 'The exchange was expected in the list');

        Expect::same($table->getColumn(0), Vocabulary::describeIntents($exchange->possibleIntentsFor($this->application->signedIn(), $this->application->now())));
    }

    #[Then('je ne peux rien sur la timeline')]
    public function iMayDoNothingOnTheTimeline(): void
    {
        Expect::same([], $this->offeredOnTheTimeline());
    }

    #[Then('je peux lire la suite après le dernier')]
    public function iMayReadWhatFollows(): void
    {
        $timeline = Expect::present($this->timeline, 'A timeline was expected');
        $next = Expect::present($timeline->next, 'A next slice was expected');
        $last = array_last($timeline->exchanges);
        $following = $this->viewTimelineOf($this->timelineOf, after: $next);
        $older = array_filter($following->exchanges ?? [], static fn (ExchangeInTimeline $exchange): bool => $exchange->occurredAt < $last?->occurredAt);

        Expect::same(count($this->storedTimelineOf($this->timelineOf)) - count($timeline->exchanges), count($older));
    }

    /**
     * @return list<string>
     */
    private function offeredOnTheTimeline(): array
    {
        return Expect::present($this->timelineIntents, sprintf('What the timeline offers was expected, got: %s', $this->application->refusal()?->getMessage()));
    }

    /**
     * Plans an exchange with a contact. From an organization's card, it plans one with the organization or with
     * one of its contacts.
     */
    private function plan(string $prospectorId, string $from, string $interlocutor, string $channel, \DateTimeImmutable $plannedAt, ?int $minutes, ?string $place = null, ?string $link = null, ?string $agenda = null, bool $linkRequested = false, bool $byAnAI = false): void
    {
        $id = $this->application->newIdentity();
        $personId = $this->scenario->isAnOrganization($interlocutor) ? null : $this->scenario->personIdOf($interlocutor);
        $this->application->dispatch($this->scenario->isAnOrganization($from)
            ? new PlanOrganizationExchange($prospectorId, $id, $this->scenario->idOf($from), $personId, $channel, $plannedAt, $minutes, $agenda, $this->application->now(), $place, $link, $linkRequested, $byAnAI)
            : new PlanExchange($prospectorId, $id, (string) $personId, $channel, $plannedAt, $minutes, $agenda, $this->application->now(), $place, $link, $linkRequested, $byAnAI));
        $this->lastNoted = null === $this->application->refusal() ? $id : null;
        $this->lastNotedWith = $interlocutor;
        $this->scenario->rememberTheExchange($id);
    }

    private function expectPlanned(): void
    {
        Expect::that(null !== $this->lastNoted, sprintf('An exchange was expected to be planned, got: %s', $this->application->refusal()?->getMessage()));
    }

    /**
     * @return list<ExchangeInTimeline>
     */
    private function upcomingOf(string $name): array
    {
        $upcoming = Expect::present($this->viewUpcomingOf($name), sprintf('The upcoming exchanges were expected, got: %s', $this->application->refusal()?->getMessage()));

        return $upcoming->exchanges;
    }

    private function viewUpcomingOf(string $name): ?Timeline
    {
        $prospector = $this->application->signedIn();

        return $this->scenario->isAnOrganization($name)
            ? $this->application->viewOrganizationUpcomingExchanges(new ViewOrganizationUpcomingExchanges($prospector, $this->scenario->idOf($name), $this->application->now()))
            : $this->application->viewUpcomingExchanges(new ViewUpcomingExchanges($prospector, $this->scenario->personIdOf($name), $this->application->now()));
    }

    private function noteFrom(string $organization, ?string $personId, string $channel, string $direction, \DateTimeImmutable $occurredAt): void
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch(new LogOrganizationExchange($this->application->signedIn(), $id, $this->scenario->idOf($organization), $personId, $channel, $direction, $occurredAt, null, false, $this->application->now()));
        $this->lastNoted = null === $this->application->refusal() ? $id : null;
    }

    private function note(string $contact, string $channel, string $direction, \DateTimeImmutable $occurredAt, ?string $text, bool $missed): void
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch(new LogExchange($this->application->signedIn(), $id, $this->scenario->personIdOf($contact), $channel, $direction, $occurredAt, $text, $missed, $this->application->now()));
        $this->lastNoted = null === $this->application->refusal() ? $id : null;
        $this->lastNotedWith = $contact;
    }

    /**
     * @param list<OrganizationId> $keptFor
     */
    private function arrange(string $contact, array $keptFor, ExchangeFacts $facts): void
    {
        $me = $this->scenario->meAsProspector();
        $correspondent = new ContactCorrespondent($this->scenario->contactIdOf($contact), $keptFor);
        $exchange = Exchange::noted(new Gesture($me->accountId, $me->id, $this->application->now()), new ExchangeId($this->application->newIdentity()), $correspondent, Noting::of($facts, ExchangeStatus::Done));
        $this->application->exchanges->save($exchange);
        $this->arranged[] = $exchange->id()->value;
    }

    private function viewTimelineOf(string $name, ?string $after = null): ?Timeline
    {
        $prospector = $this->application->signedIn();

        return $this->scenario->isAnOrganization($name)
            ? $this->application->viewOrganizationTimeline(new ViewOrganizationTimeline($prospector, $this->scenario->idOf($name), $this->application->now(), $after))
            : $this->application->viewTimeline(new ViewTimeline($prospector, $this->scenario->personIdOf($name), $this->application->now(), $after));
    }

    /**
     * @return list<ExchangeInTimeline>
     */
    private function timelineOfNow(string $name): array
    {
        $timeline = $this->viewTimelineOf($name);
        $timeline = Expect::present($timeline, sprintf('A timeline was expected, got: %s', $this->application->refusal()?->getMessage()));

        return $timeline->exchanges;
    }

    /**
     * The exchanges saved for the timeline, with the most recent moment first.
     *
     * @return list<Exchange>
     */
    private function storedTimelineOf(string $name): array
    {
        $stored = $this->scenario->isAnOrganization($name)
            ? $this->application->exchanges->keptFor($this->scenario->organizationNamed($name)->id())
            : $this->application->exchanges->withContact(new ContactId($this->scenario->personIdOf($name)), $this->scenario->meAsProspector()->accountId);
        usort($stored, static fn (Exchange $a, Exchange $b): int => [StateOf::the($b)->object('facts', ExchangeFacts::class)->occurredAt, (string) $b->id()] <=> [StateOf::the($a)->object('facts', ExchangeFacts::class)->occurredAt, (string) $a->id()]);

        return $stored;
    }

    /**
     * Who took part in the exchange: the contact, or the timeline's organization itself.
     */
    private function interlocutorOf(ExchangeInTimeline $exchange, string $timelineOf): string
    {
        return null === $exchange->personId ? $timelineOf : $this->scenario->nameOfPersonAsRead(new ContactId($exchange->personId));
    }

    /**
     * @return array<string, string>
     */
    private function describe(ExchangeInTimeline $exchange, string $timelineOf): array
    {
        return [
            'moment' => Vocabulary::describeFrenchMoment($exchange->occurredAt),
            'interlocuteur' => $this->interlocutorOf($exchange, $timelineOf),
            'canal' => Vocabulary::describeChannel($exchange->channel),
            'durée' => Vocabulary::describeDuration($exchange->durationInMinutes),
            'statut' => Vocabulary::describeStatus($exchange->status),
            'annulé par' => Vocabulary::describeCanceller($exchange->canceller),
            'de' => Vocabulary::describeFrenchMoment($exchange->occurredAt),
            'à' => Vocabulary::describeFrenchMoment($exchange->occurredAt->modify(sprintf('+%d minutes', $exchange->durationInMinutes ?? 0))),
            'sens' => Vocabulary::describeDirection($exchange->direction),
            'texte' => (string) $exchange->text,
            'signalé' => Vocabulary::describeYesOrNo($exchange->textFlagged),
            'contact' => Vocabulary::describeContactPresence($exchange->contactPresence),
            'texte à rendre conforme' => Vocabulary::describeYesOrNo($exchange->textToRedact),
            'à rendre conforme' => Vocabulary::describeYesOrNo($exchange->toRedact),
            'provenance' => Vocabulary::describeProvenance($exchange->importedFrom),
            'badge' => Vocabulary::describeBadge($exchange->createdByAnAI),
        ];
    }
}
