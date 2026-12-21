<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\Task;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The lists of to-dos the views read whole, without restoring the to-dos (ADR 0088, 0113). Those to do come first,
 * soonest due first, a day without an hour before that day's hours. Those done follow, last done first.
 */
class DynamoToDoListRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-16 12:00 UTC';

    private Prospector $prospector;
    private ContactId $contact;
    private Organization $acme;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
        $this->contact = new ContactId(self::newIdentity());
        $this->acme = $this->prospectWithTheContact('ACME');
    }

    public function testTheToDosOfAnOrganizationComeInOrder(): void
    {
        $this->noted('Relancer pour le devis', new Due('2026-11-20'));
        $this->noted('Rappeler avant sa réunion', new Due('2026-11-14', '08:30'), forTheOrganization: true);
        $this->doneAt('2026-11-16 10:00 UTC', $this->noted('Préparer la démo', new Due('2026-11-15')));
        $this->noted('Envoyer mon CV', new Due('2026-11-14'));
        $this->doneAt('2026-11-16 11:00 UTC', $this->noted('Appeler la RH', new Due('2026-11-13')));

        $this->assertSame(
            ['Envoyer mon CV', 'Rappeler avant sa réunion', 'Relancer pour le devis', 'Appeler la RH', 'Préparer la démo'],
            self::texts($this->toDoLists()->ofOrganization($this->acme->id())),
        );
    }

    public function testAnOrganizationNoLongerProspectedHasNoToDos(): void
    {
        $unknown = new OrganizationId(self::newIdentity());

        $this->expectExceptionObject(UnknownOrganization::identifiedBy($unknown));

        $this->toDoLists()->ofOrganization($unknown);
    }

    public function testTheToDosOfAContactComeInOrder(): void
    {
        $this->noted('Relancer pour le devis', new Due('2026-11-20'));
        $this->noted('Préparer la proposition', new Due('2026-11-13'), forTheOrganization: true);
        $this->doneAt('2026-11-16 10:00 UTC', $this->noted('Préparer la démo', new Due('2026-11-15')));
        $this->noted('Rappeler avant sa réunion', new Due('2026-11-14', '08:30'));
        $this->noted('Envoyer mon CV', new Due('2026-11-14'));

        $this->assertSame(
            ['Envoyer mon CV', 'Rappeler avant sa réunion', 'Relancer pour le devis', 'Préparer la démo'],
            self::texts($this->toDoLists()->ofContact($this->contact, $this->prospector)),
        );
    }

    public function testAnotherAccountDoesNotKnowTheContact(): void
    {
        $this->noted('Envoyer mon CV', new Due('2026-11-14'));

        $this->expectExceptionObject(UnknownContact::identifiedBy($this->contact));

        $this->toDoLists()->ofContact($this->contact, $this->stranger());
    }

    public function testAPersonNoOrganizationOfTheAccountNamesIsUnknown(): void
    {
        $person = new ContactId(self::newIdentity());

        $this->expectExceptionObject(UnknownContact::identifiedBy($person));

        $this->toDoLists()->ofContact($person, $this->prospector);
    }

    public function testTheToDosOfAContactToAttachAreThoseOfTheirAccount(): void
    {
        $met = $this->contactToAttachMetByTheProspector();
        $this->toDos()->save(ToDo::noted($this->gesture(), new ToDoId(self::newIdentity()), new ContactCorrespondent($met, []), new Task('Envoyer la proposition', new Due('2026-11-20'))));

        $this->assertSame(['Envoyer la proposition'], self::texts($this->toDoLists()->ofContact($met, $this->prospector)));
    }

    public function testAnotherAccountDoesNotKnowTheContactToAttach(): void
    {
        $met = $this->contactToAttachMetByTheProspector();

        $this->expectExceptionObject(UnknownContact::identifiedBy($met));

        $this->toDoLists()->ofContact($met, $this->stranger());
    }

    public function testTheToDosAMemberStillHasToDoComeSoonestDueFirst(): void
    {
        $this->noted('Rappeler avant sa réunion', new Due('2026-11-14', '08:30'), forTheOrganization: true);
        $this->noted('Relancer pour le devis', new Due('2026-11-20'));
        $this->doneAt('2026-11-16 10:00 UTC', $this->noted('Préparer la démo', new Due('2026-11-13')));
        $this->noted('Envoyer mon CV', new Due('2026-11-14'));

        $this->assertSame(
            ['Envoyer mon CV', 'Rappeler avant sa réunion', 'Relancer pour le devis'],
            self::texts($this->toDoLists()->stillToDoBy($this->prospector->id)),
        );
    }

    private function contactToAttachMetByTheProspector(): ContactId
    {
        $met = new ContactId(self::newIdentity());
        $now = new \DateTimeImmutable(self::NOW);
        self::service(ContactToAttachRepository::class)->save(ContactToAttach::metBy($this->prospector, $met, $now, $now));

        return $met;
    }

    private function stranger(): Prospector
    {
        return new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
    }

    private function prospectWithTheContact(string $corporateName): Organization
    {
        $organization = Organization::prospectedBy($this->gesture(), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName), new ContactDetails()));
        $organization->addContact($this->contact, $this->prospector->id, new \DateTimeImmutable(self::NOW));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }

    private function noted(string $text, Due $due, bool $forTheOrganization = false): ToDo
    {
        $correspondent = $forTheOrganization ? new OrganizationCorrespondent($this->acme->id()) : new ContactCorrespondent($this->contact, [$this->acme->id()]);
        $toDo = ToDo::noted($this->gesture(), new ToDoId(self::newIdentity()), $correspondent, new Task($text, $due));
        $this->toDos()->save($toDo);

        return $toDo;
    }

    private function doneAt(string $at, ToDo $toDo): void
    {
        $toDo->tickOff($this->prospector->id, new \DateTimeImmutable($at));
        $this->toDos()->save($toDo);
    }

    private function gesture(): Gesture
    {
        return new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::NOW));
    }

    /**
     * @param list<ToDoInList> $toDos
     *
     * @return list<string>
     */
    private static function texts(array $toDos): array
    {
        return array_map(static fn (ToDoInList $toDo): string => $toDo->text, $toDos);
    }

    private function toDoLists(): ToDoListRetriever
    {
        return self::service(ToDoListRetriever::class);
    }

    private function toDos(): ToDoRepository
    {
        return self::service(ToDoRepository::class);
    }
}
