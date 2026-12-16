<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags\ConsultContactTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\ConsultOrganizationTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\OrganizationTagsResponse;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultSuggestedTags\ConsultSuggestedTags;
use Prospecter\Core\Campaigns\Application\Tagging\PutTags\PutTags;
use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Application\Tagging\TakeOffTag\TakeOffTag;
use Prospecter\Core\Campaigns\Domain\Model\ContactId as CampaignsContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId as CampaignsOrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Tagging;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;

/**
 * The tags that the members put by hand on their organizations and contacts, and the tags proposed to their account
 * (Campaigns, ADR 0138).
 */
final class TagContext implements Context
{
    use SharesTheScenario;

    private const array FAMILIES = [
        'type d\'organisation' => 'organizationType',
        'relation avec le contact' => 'relationship',
        'technos' => 'technology',
    ];
    private const string MINE = 'mes tags';

    /** @var list<OrganizationTagsResponse> */
    private array $read = [];

    #[When('/^je tague "(?<holder>[^"]+)" avec (?<tags>"[^"]*"(?: et "[^"]*")*)$/')]
    public function iTag(string $holder, string $tags): void
    {
        [$kind, $id] = $this->holderNamed($holder);
        $this->application->dispatch(new PutTags($this->application->signedIn(), $kind, $id, self::listed($tags), $this->application->now()));
    }

    #[When('je retire le tag :tag de :holder')]
    public function iUntag(string $tag, string $holder): void
    {
        [$kind, $id] = $this->holderNamed($holder);
        $this->application->dispatch(new TakeOffTag($this->application->signedIn(), $kind, $id, $tag, $this->application->now()));
    }

    #[Given(':holder est tagué :tag')]
    public function isTagged(string $holder, string $tag): void
    {
        $this->tag($this->scenario->me()->accountId(), $this->holderOf($holder), $tag);
    }

    #[Given('un prospecteur de :account a créé le tag :tag')]
    public function aProspectorOfCreatedTheTag(string $account, string $tag): void
    {
        $accountId = $this->scenario->accountIdOf($account);
        $organization = Organization::prospectedBy($this->scenario->aGestureIn($accountId), new OrganizationId($this->application->newIdentity()), new StartingPoint(new LegalIdentity('Organisation de '.$account), new ContactDetails()));
        $this->application->organizations->save($organization);
        $this->tag($accountId, Holder::organization(new CampaignsOrganizationId($organization->id()->value)), $tag);
    }

    #[Given('l\'organisation :name appartient à :owner, taguée :tags')]
    public function aTaggedOrganizationProspectedBy(string $name, string $owner, string $tags): void
    {
        $accountId = $this->scenario->accountIdOf($owner);
        $organization = Organization::prospectedBy($this->scenario->aGestureIn($accountId), new OrganizationId($this->application->newIdentity()), new StartingPoint(new LegalIdentity($name), new ContactDetails()));
        $this->scenario->save($name, $organization);

        foreach (explode(' ', $tags) as $tag) {
            $this->tag($accountId, Holder::organization(new CampaignsOrganizationId($organization->id()->value)), $tag);
        }
    }

    #[When('/^je consulte les tags de (?<organizations>"[^"]+"(?: et "[^"]+")+)$/')]
    public function iConsultTheTagsOfTheOrganizations(string $organizations): void
    {
        $ids = array_map($this->scenario->idOf(...), self::listed($organizations));
        $this->read = $this->application->consultOrganizationTags(new ConsultOrganizationTags($this->application->signedIn(), $ids))->organizations ?? [];
    }

    #[Then('les tags lus sont :')]
    public function theTagsReadAre(TableNode $table): void
    {
        $read = array_map(fn (OrganizationTagsResponse $organization): array => ['organisation' => $this->scenario->nameOf(new OrganizationId($organization->organizationId)), 'tags' => implode(' ', $organization->tags)], $this->read);

        Expect::same($table->getColumnsHash(), $read);
    }

    #[Then('les tags automatiques proposés de mon compte sont :tags')]
    public function theProposedAutomaticTagsAre(string $tags): void
    {
        Expect::same($tags, implode(' ', $this->suggested()->automatic));
    }

    #[Then('les tags automatiques proposés pour chercher mes organisations sont :tags')]
    public function theProposedAutomaticTagsOfTheOrganizationsAre(string $tags): void
    {
        Expect::same($tags, implode(' ', $this->suggested()->ofOrganizations));
    }

    #[Then('les tags de :holder sont :tags')]
    public function theTagsAre(string $holder, string $tags): void
    {
        Expect::same($tags, implode(' ', $this->tagsOf($holder)));
    }

    #[Then(':tag fait partie des tags proposés de mon compte')]
    public function isProposed(string $tag): void
    {
        Expect::that(in_array($tag, $this->proposed(), true), sprintf('%s is not proposed', $tag));
    }

    #[Then(':tag ne fait plus partie des tags proposés de mon compte')]
    #[Then(':tag ne fait pas partie des tags proposés de mon compte')]
    public function isNotProposed(string $tag): void
    {
        Expect::that(!in_array($tag, $this->proposed(), true), sprintf('%s is proposed', $tag));
    }

    #[Then('les tags proposés de mon compte sont :')]
    public function theProposedTagsAre(TableNode $table): void
    {
        $suggested = $this->suggested();
        $read = [];

        foreach ($table->getColumnsHash() as $row) {
            $tags = self::MINE === $row['famille'] ? $suggested->own : ($suggested->predefined[self::FAMILIES[$row['famille']]] ?? []);
            $read[] = ['famille' => $row['famille'], 'tags' => implode(' ', $tags)];
        }

        Expect::same(array_map(static fn (array $row): array => ['famille' => $row['famille'], 'tags' => trim($row['tags'])], $table->getColumnsHash()), $read);
        Expect::same(array_values(self::FAMILIES), array_keys($suggested->predefined));
    }

    #[Then('les tags proposés de mon compte sont, parmi les miens, :tags')]
    public function myOwnProposedTagsAre(string $tags): void
    {
        Expect::same($tags, implode(' ', $this->suggested()->own));
    }

    #[Then('aucun tag n\'est gardé pour :holder')]
    public function noTagIsKeptFor(string $holder): void
    {
        $holder = $this->holderOf($holder);
        Expect::that(null === $this->application->taggings->find($this->scenario->me()->accountId(), $holder), sprintf('Tags are kept for %s', $holder->id));
    }

    #[Then('aucun tag n\'est gardé pour :holder ni pour :other')]
    public function noTagIsKeptForEither(string $holder, string $other): void
    {
        $this->noTagIsKeptFor($holder);
        $this->noTagIsKeptFor($other);
    }

    #[Then('aucun statut n\'est gardé pour :holder')]
    public function noStatusIsKeptFor(string $holder): void
    {
        Expect::same(null, $this->application->database->campaignsStatus($this->scenario->me()->accountId()->value, $this->holderOf($holder)));
    }

    #[Then('aucun statut n\'est gardé pour :holder ni pour :other')]
    public function noStatusIsKeptForEither(string $holder, string $other): void
    {
        $this->noStatusIsKeptFor($holder);
        $this->noStatusIsKeptFor($other);
    }

    private function tag(AccountId $accountId, Holder $holder, string $tag): void
    {
        $tagging = $this->application->taggings->find($accountId, $holder) ?? Tagging::of($accountId, $holder, new MemberId($this->application->newIdentity()), $this->application->now());
        $tagging->tagWith([Tag::written($tag)], by: new MemberId($this->application->newIdentity()), at: $this->application->now());
        $this->application->taggings->save($tagging);
    }

    /**
     * @return list<string>
     */
    private function tagsOf(string $holder): array
    {
        if ($this->scenario->isAnOrganization($holder)) {
            return $this->application->consultOrganizationTags(new ConsultOrganizationTags($this->application->signedIn(), [$this->scenario->idOf($holder)]))?->organizations[0]->tags ?? [];
        }

        return $this->application->consultContactTags(new ConsultContactTags($this->application->signedIn(), $this->scenario->personIdOf($holder)))?->contact->own ?? [];
    }

    /**
     * @return list<string>
     */
    private function proposed(): array
    {
        $suggested = $this->suggested();

        return [...array_merge(...array_values($suggested->predefined)), ...$suggested->own];
    }

    private function suggested(): SuggestedTags
    {
        return $this->application->consultSuggestedTags(new ConsultSuggestedTags($this->application->signedIn())) ?? throw new \LogicException(sprintf('The tags proposed were refused: %s', $this->application->refusal()?->getMessage()));
    }

    /**
     * @return array{string, string} what a request names: the kind of holder it tags, and the holder's id
     */
    private function holderNamed(string $name): array
    {
        $holder = $this->holderOf($name);

        return [$holder->kind->value, $holder->id->value];
    }

    private function holderOf(string $name): Holder
    {
        return $this->scenario->isAnOrganization($name)
            ? Holder::organization(new CampaignsOrganizationId($this->scenario->idOf($name)))
            : Holder::contact(new CampaignsContactId($this->scenario->personIdOf($name)));
    }

    /**
     * @return list<string> the tags in `"#ESN" et "#APPORTEUR"`
     */
    private static function listed(string $tags): array
    {
        preg_match_all('/"([^"]*)"/', $tags, $matches);

        return $matches[1];
    }
}
