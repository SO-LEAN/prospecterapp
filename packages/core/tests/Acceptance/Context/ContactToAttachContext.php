<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\Prospecting\Application\Contact\EraseContactLeftUnattached\EraseContactLeftUnattached;
use Prospecter\Core\Prospecting\Application\Contact\ForgetContactToAttach\ForgetContactToAttach;
use Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach\HandOverContactToAttach;
use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposedOrganization;
use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposeOrganizationToAttach;
use Prospecter\Core\Prospecting\Application\Contact\TransferContact\TransferContact;
use Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo\ViewColleaguesToTransferTo;
use Prospecter\Core\Prospecting\Application\Contact\ViewContactToAttach\ViewContactToAttach;
use Prospecter\Core\Prospecting\Application\ContactToAttachInList;
use Prospecter\Core\Prospecting\Application\Exchange\PlanExchange\PlanExchange;
use Prospecter\Core\Prospecting\Contract\Event\UnattachedContactErased;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHold;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased as ErasedWithoutAttachment;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Service\OrphanContacts;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\StateOf;

/**
 * The contacts to attach (ADR 0146). A contact to attach is a person who took a meeting with the signed-in member.
 * The contact stays without an organization until the member attaches them. Otherwise, it is erased 30 days after
 * its last meeting.
 */
final class ContactToAttachContext implements Context
{
    use SharesTheScenario;

    /** The identity of the contact last looked at to attach. */
    private string $asked = '';

    private string $lastMet = '';
    private ?ProposedOrganization $proposed = null;

    /** @var array<string, string>|null the holder's member id, by person id */
    private ?array $holders = null;

    /** @var list<string>|null the member ids of the colleagues proposed */
    private ?array $colleagues = null;

    /**
     * Arranges the contact as a meeting's booking will do. The person is collected without an organization. The
     * signed-in member meets them and plans the meeting.
     */
    #[Given('/^"(?<name>[^"]+)" \((?<email>[^)]+)\) a pris une visio avec moi le (?<day>\S+) à (?<time>\S+)$/')]
    public function aPersonTookAVideoCallWithMe(string $name, string $email, string $day, string $time): void
    {
        $meeting = Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time));
        $holder = $this->scenario->meAsProspector();
        [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, null);
        $person = Person::collectToAttach($this->application->readers->readerFrom($holder->id), new PersonId($this->application->newIdentity()), new ContactCard(new PersonName($firstName, $lastName), new ContactDetails(new Email($email))), $this->application->now());
        $this->application->persons->save($person);
        $this->scenario->rememberPerson($name, $person->id());
        $this->application->contactsToAttach->save(ContactToAttach::metBy($holder, new ContactId($person->id()->value), $meeting, $this->application->now()));
        $this->application->dispatch(new PlanExchange($holder->id->value, $this->application->newIdentity(), $person->id()->value, Channel::VideoCall->value, $meeting, null, null, $this->application->now()));
        Expect::that(null === $this->application->refusal(), sprintf('The meeting was expected to be planned, got: %s', $this->application->refusal()?->getMessage()));
        $this->lastMet = $name;
    }

    /**
     * Arranges a contact to attach as a booking recorded them before the contacts' list arranged them: no reaction
     * tracked where they stand.
     */
    #[Given('/^"(?<name>[^"]+)" \((?<email>[^)]+)\) attend que je le rattache, enregistré avant que la liste des contacts les range$/')]
    public function waitsForMeSinceBeforeTheListArrangedThem(string $name, string $email): void
    {
        $holder = $this->scenario->meAsProspector();
        [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, null);
        $person = Person::collectToAttach($this->application->readers->readerFrom($holder->id), new PersonId($this->application->newIdentity()), new ContactCard(new PersonName($firstName, $lastName), new ContactDetails(new Email($email))), $this->application->now());
        $this->application->persons->save($person);
        $this->scenario->rememberPerson($name, $person->id());
        $this->application->contactsToAttach->save(ContactToAttach::metBy($holder, new ContactId($person->id()->value), $this->application->now(), $this->application->now()));
    }

    /**
     * Arranges a contact to attach that a campaign kept before campaigns left them out. Its organization removes it
     * without running the reactions, and the signed-in member holds it.
     */
    #[Given(':name ne travaille plus pour :organization et attend que je la rattache')]
    public function noLongerWorksForAndWaitsForMe(string $name, string $organization): void
    {
        $contact = new ContactId($this->scenario->personIdOf($name));
        $prospect = $this->scenario->organizationNamed($organization);
        $prospect->removeContact($contact, by: $this->scenario->managerOf($prospect), at: $this->application->now(), orphans: new OrphanContacts($this->application->organizations));
        $this->application->organizations->save($prospect);
        $this->application->contactsToAttach->save(ContactToAttach::metBy($this->scenario->meAsProspector(), $contact, $this->application->now(), $this->application->now()));
    }

    #[Then('/^"(?<name>[^"]+)" est un contact à rattacher, effacée? le (?<day>\S+) sans rattachement$/')]
    public function isAContactToAttach(string $name, string $day): void
    {
        $toAttach = $this->contactToAttach($name);
        $toAttach = Expect::present($toAttach, sprintf('"%s" is no contact to attach', $name));

        Expect::same($day, $this->dayOf($toAttach->erasableFrom));
    }

    /**
     * Hands the contact over, as the reaction to the removal of the member who held them does.
     */
    #[When('le contact à rattacher :contact de :former, retiré par :administrator, lui revient')]
    public function theContactToAttachComesBackTo(string $contact, string $former, string $administrator): void
    {
        $this->application->dispatch(new HandOverContactToAttach($this->scenario->personIdOf($contact), $this->scenario->memberIdOf($former)->value, $this->scenario->memberIdOf($administrator)->value, $this->application->now()));
    }

    #[When('la réaction à l\'effacement de :contact la retire des contacts à rattacher')]
    public function theReactionToTheErasureForgetsTheContactToAttach(string $contact): void
    {
        $this->application->dispatch(new ForgetContactToAttach(
            accountId: $this->scenario->me()->accountId()->value,
            memberId: $this->application->signedIn(),
            personId: $this->scenario->personIdOf($contact),
            executedAt: $this->application->now(),
        ));
    }

    #[Then(':member détient :contact à rattacher')]
    public function holdsTheContactToAttach(string $member, string $contact): void
    {
        $toAttach = Expect::present($this->application->contactsToAttach->find(new ContactId($this->scenario->personIdOf($contact))), sprintf('"%s" is no contact to attach', $contact));

        Expect::that($toAttach->isHeldBy($this->scenario->memberIdOf($member)), sprintf('"%s" was expected to hold "%s"', $member, $contact));
    }

    /**
     * Arranges an attachment that happened meanwhile: the contact is no longer to attach.
     */
    #[Given(':name a été rattachée entre-temps')]
    public function wasAttachedMeanwhile(string $name): void
    {
        $this->application->contactsToAttach->remove(Expect::present($this->application->contactsToAttach->find(new ContactId($this->scenario->personIdOf($name))), sprintf('"%s" is no contact to attach', $name)));
    }

    #[Then(':name n\'est plus à rattacher')]
    public function isNoLongerToAttach(string $name): void
    {
        Expect::same(null, $this->contactToAttach($name));
    }

    #[Then('la visio avec :contact est gardée pour :organization')]
    public function theVideoCallIsKeptFor(string $contact, string $organization): void
    {
        $kept = array_map(static fn (Exchange $exchange): array => array_map(static fn (OrganizationId $id): string => $id->value, StateOf::the($exchange)->listOf('keptFor', OrganizationId::class)), $this->exchangesWith($contact));

        Expect::same([[$this->scenario->organizationNamed($organization)->id()->value]], $kept);
    }

    #[When('/^je regarde à quelle organisation (?:la|le) rattacher$/')]
    public function iLookWhereToAttach(): void
    {
        $this->iLookWhereToAttachTheContact($this->lastMet);
        Expect::that(null === $this->application->refusal(), sprintf('Refused: %s', $this->application->refusal()?->getMessage()));
    }

    #[When('je regarde à quelle organisation rattacher :contact')]
    public function iLookWhereToAttachTheContact(string $contact): void
    {
        $this->asked = $this->scenario->personIdOf($contact);
        $this->proposed = $this->application->proposeOrganizationToAttach(new ProposeOrganizationToAttach($this->application->signedIn(), $this->asked));
    }

    #[Then('le refus nomme le contact regardé')]
    public function theRefusalNamesTheContactLookedAt(): void
    {
        Expect::same(sprintf('Contact %s not found', $this->asked), $this->application->refusal()?->getMessage());
    }

    #[Then(':organization est proposée')]
    public function theOrganizationIsProposed(string $organization): void
    {
        Expect::same($this->scenario->idOf($organization), $this->proposed?->id);
    }

    #[Then('aucune organisation n\'est proposée')]
    public function noOrganizationIsProposed(): void
    {
        Expect::same(null, $this->proposed);
    }

    #[When('je demande lesquels de ces contacts un autre membre détient :')]
    public function iAskWhichOfTheseContactsAnotherMemberHolds(TableNode $contacts): void
    {
        $personIds = array_map(fn (array $row): string => $this->scenario->personIdOf((string) $row[0]), $contacts->getRows());
        $this->holders = $this->application->whichContactsOthersHold(new WhichContactsOthersHold($this->application->signedIn(), $personIds));
    }

    #[Then('un autre membre détient :')]
    public function anotherMemberHolds(TableNode $table): void
    {
        $holders = Expect::present($this->holders, sprintf('Holders were expected, got: %s', $this->application->refusal()?->getMessage()));
        $expected = array_column(array_map(fn (array $row): array => [$this->scenario->personIdOf($row['contact']), $this->scenario->memberIdOf($row['détenteur'])->value], $table->getColumnsHash()), 1, 0);

        Expect::same($expected, $holders);
    }

    #[Then('aucun autre membre ne détient ces contacts')]
    public function noOtherMemberHoldsTheseContacts(): void
    {
        Expect::same([], Expect::present($this->holders, sprintf('Holders were expected, got: %s', $this->application->refusal()?->getMessage())));
    }

    #[When('je regarde à qui transférer :contact, parmi :')]
    public function iLookToWhomToTransfer(string $contact, TableNode $members): void
    {
        $memberIds = array_map(fn (array $row): string => $this->memberIdNamed((string) $row[0]), $members->getRows());
        $this->colleagues = $this->application->viewColleaguesToTransferTo(new ViewColleaguesToTransferTo($this->application->signedIn(), $this->scenario->personIdOf($contact), $memberIds));
    }

    #[Then('on me propose de le transférer à :')]
    public function iAmProposedToTransferTo(TableNode $members): void
    {
        $expected = array_map(fn (array $row): string => $this->memberIdNamed((string) $row[0]), $members->getRows());

        Expect::same($expected, Expect::present($this->colleagues, sprintf('Colleagues were expected, got: %s', $this->application->refusal()?->getMessage())));
    }

    #[Then('on ne me propose aucun collègue')]
    public function noColleagueIsProposed(): void
    {
        Expect::same([], Expect::present($this->colleagues, sprintf('Colleagues were expected, got: %s', $this->application->refusal()?->getMessage())));
    }

    #[When('je transfère :contact à :colleague')]
    public function iTransferTo(string $contact, string $colleague): void
    {
        $this->application->dispatch(new TransferContact($this->application->signedIn(), $this->scenario->personIdOf($contact), $this->scenario->memberIdOf($colleague)->value, $this->application->now()));
    }

    #[Then(':member détient :contact')]
    public function holds(string $member, string $contact): void
    {
        Expect::that(null !== $this->contactToAttachHeldBy($this->scenario->memberIdOf($member), $contact), sprintf('"%s" does not hold "%s"', $member, $contact));
    }

    #[Then(':member ne détient pas :contact')]
    public function doesNotHold(string $member, string $contact): void
    {
        Expect::same(null, $this->contactToAttachHeldBy($this->scenario->memberIdOf($member), $contact));
    }

    #[Then('le transfert est refusé, pour la raison :reason')]
    public function theTransferIsRefusedFor(string $reason): void
    {
        Expect::same($reason, $this->application->refusal()?->reason);
    }

    #[Then('/^le refus nomme le contact "(?<name>[^"]+)"$/')]
    public function theRefusalNamesTheContact(string $name): void
    {
        Expect::same(['contactId' => $this->scenario->personIdOf($name)], $this->application->refusal()?->context);
    }

    #[Then('le refus nomme le membre :name')]
    public function theRefusalNamesTheMember(string $name): void
    {
        Expect::same(['colleagueId' => $this->scenario->memberIdOf($name)->value], $this->application->refusal()?->context);
    }

    #[Then('je ne détiens plus :contact')]
    public function iNoLongerHold(string $contact): void
    {
        Expect::same(null, $this->contactToAttachHeldBy(new MemberId($this->application->signedIn()), $contact));
    }

    #[When('les contacts jamais rattachés sont effacés')]
    public function theContactsLeftUnattachedAreErased(): void
    {
        $this->application->eraseContactsLeftUnattached();
    }

    #[When('l\'effacement de :name est demandé de nouveau')]
    public function itsErasureIsAskedAgain(string $name): void
    {
        $this->application->dispatch(new EraseContactLeftUnattached($this->scenario->personIdOf($name), $this->application->now()));
    }

    /**
     * Publishes the erasure of a contact nobody attached, even when the contact has an organization since. This happens
     * when the contact's attachment overtakes the erasure's delivery.
     */
    #[When('l\'effacement sans rattachement de :name est publié')]
    public function theErasureWithoutAttachmentIsPublished(string $name): void
    {
        $this->application->publishAgain(new ErasedWithoutAttachment($this->accountOfMine(), new MemberId($this->application->signedIn()), new ContactId($this->scenario->personIdOf($name)), $this->application->now()));
    }

    #[Then(':name est effacée')]
    public function isErased(string $name): void
    {
        $person = new PersonId($this->scenario->personIdOf($name));

        Expect::same([[], null], [$this->application->persons->ofIds([$person]), $this->application->contactsToAttach->find(new ContactId($person->value))]);
    }

    /**
     * The other contexts learn that the holder erased the contact, and when.
     */
    #[Then('l\'effacement de :name est publié aux autres contextes')]
    public function itsErasureIsPublished(string $name): void
    {
        $published = array_map(self::factsOf(...), $this->application->events->published(UnattachedContactErased::class));

        Expect::same([[$this->accountOfMine()->value, $this->application->signedIn(), $this->scenario->personIdOf($name), self::instant($this->application->now())]], $published);
    }

    #[Then('ses échanges et ses actions à faire sont effacés')]
    public function itsExchangesAndToDosAreErased(): void
    {
        Expect::same([[], []], [$this->exchangesWith($this->lastMet), $this->application->toDos->forContact(new ContactId($this->scenario->personIdOf($this->lastMet)), $this->accountOfMine())]);
    }

    private function memberIdNamed(string $name): string
    {
        return 'moi' === $name ? $this->application->signedIn() : $this->scenario->memberIdOf($name)->value;
    }

    private function contactToAttachHeldBy(MemberId $member, string $name): ?ContactToAttachInList
    {
        return $this->application->viewContactToAttach(new ViewContactToAttach($member->value, $this->scenario->personIdOf($name)));
    }

    private function contactToAttach(string $name): ?ContactToAttachInList
    {
        return $this->contactToAttachHeldBy(new MemberId($this->application->signedIn()), $name);
    }

    /**
     * @return list<Exchange>
     */
    private function exchangesWith(string $contact): array
    {
        return $this->application->exchanges->withContact(new ContactId($this->scenario->personIdOf($contact)), $this->accountOfMine());
    }

    private function accountOfMine(): AccountId
    {
        return $this->application->prospectors->prospectorFrom(new MemberId($this->application->signedIn()))->accountId;
    }

    /**
     * @return list<string>
     */
    private static function factsOf(UnattachedContactErased $erased): array
    {
        return [$erased->accountId, $erased->memberId, $erased->personId, self::instant($erased->occurredAt)];
    }

    private static function instant(\DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }

    private function dayOf(\DateTimeImmutable $moment): string
    {
        return $moment->setTimezone($this->application->readerClock())->format('d/m/Y');
    }
}
