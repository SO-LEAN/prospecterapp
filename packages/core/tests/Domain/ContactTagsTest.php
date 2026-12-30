<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Domain\Model\ContactTags;
use Prospecter\Core\Campaigns\Domain\Model\InheritedTag;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;

final class ContactTagsTest extends TestCase
{
    private const string ACME = '019a0000-0000-7000-8000-000000000001';
    private const string GLOBEX = '019a0000-0000-7000-8000-000000000002';

    public function testAnInheritedTagNamesEveryOrganizationItComesFromInTheOrderOfTheirIdentities(): void
    {
        $tags = ContactTags::of([], [self::GLOBEX => self::tags('#IT_SERVICES_FIRM'), self::ACME => self::tags('#IT_SERVICES_FIRM', '#PHP')], Reach::none(), []);

        $this->assertSame([['#IT_SERVICES_FIRM', [self::ACME, self::GLOBEX]], ['#PHP', [self::ACME]]], self::described($tags->inherited));
    }

    public function testAContactWithoutAStatusCarriesTheTagOfTheContactsNeverContacted(): void
    {
        $tags = ContactTags::of([], [], Reach::none(), []);

        $this->assertTrue($tags->carriesAll(TagSelection::of(['#NEVER_CONTACTED'])));
    }

    public function testAContactCarriesTheTagOfItsStatusAndNoOther(): void
    {
        $tags = ContactTags::of([], [], Reach::none(), [])->withStatus(ProspectingStatus::InConversation);

        $this->assertSame([true, false], [$tags->carriesAll(TagSelection::of(['#IN_CONVERSATION'])), $tags->carriesAll(TagSelection::of(['#NEVER_CONTACTED']))]);
    }

    public function testAContactThatNoOrganizationNamesWaitsToBeAttached(): void
    {
        $tags = ContactTags::of(self::tags('#IT_SERVICES_FIRM'), [], new Reach(true, false, false, false), []);

        $this->assertTrue($tags->waitsToBeAttached());
    }

    public function testAContactThatAnOrganizationNamesIsAttachedEvenWhenTheOrganizationCarriesNoTag(): void
    {
        $tags = ContactTags::of([], [self::ACME => []], Reach::none(), []);

        $this->assertFalse($tags->waitsToBeAttached());
    }

    public function testATagCarriedByHandIsItsOwnShownOnce(): void
    {
        $tags = ContactTags::of(self::tags('#PHP'), [self::ACME => self::tags('#PHP', '#IT_SERVICES_FIRM')], Reach::none(), []);

        $this->assertSame(['#PHP'], self::written($tags->own));
        $this->assertSame([['#IT_SERVICES_FIRM', [self::ACME]]], self::described($tags->inherited));
    }

    public function testEachListIsInTheOrderOfTheNamesOfTheTags(): void
    {
        $tags = ContactTags::of(self::tags('#TECH', '#CLIENT'), [self::ACME => self::tags('#PHP', '#IT_SERVICES_FIRM')], new Reach(true, true, true, true), []);

        $this->assertSame(['#CLIENT', '#TECH'], self::written($tags->own));
        $this->assertSame(['#IT_SERVICES_FIRM', '#PHP'], array_column(self::described($tags->inherited), 0));
        $this->assertSame(['#EMAIL', '#LINKEDIN', '#PHONE', '#SMS'], self::written($tags->automatic));
    }

    public function testATagSetByWhereAnOrganizationIsIsInheritedAsGeographic(): void
    {
        $tags = ContactTags::of([], [self::ACME => self::tags('#IT_SERVICES_FIRM')], Reach::none(), [self::ACME => self::tags('#STRASBOURG')]);

        $this->assertSame([['#IT_SERVICES_FIRM', [self::ACME]], ['#STRASBOURG', [self::ACME]]], self::described($tags->inherited));
        $this->assertSame(['#STRASBOURG'], self::geographic($tags->inherited));
    }

    public function testAGeographicTagNamesEveryOrganizationWhereItIs(): void
    {
        $tags = ContactTags::of([], [], Reach::none(), [self::GLOBEX => self::tags('#STRASBOURG'), self::ACME => self::tags('#STRASBOURG', '#67')]);

        $this->assertSame([['#67', [self::ACME]], ['#STRASBOURG', [self::ACME, self::GLOBEX]]], self::described($tags->inherited));
        $this->assertSame(['#67', '#STRASBOURG'], self::geographic($tags->inherited));
    }

    public function testAnOrganizationWithoutTagsGivesNone(): void
    {
        $this->assertSame([], ContactTags::of([], [self::ACME => []], Reach::none(), [])->inherited);
    }

    #[DataProvider('selections')]
    public function testItsOwnInheritedAndAutomaticTagsCountAlikeForASelection(string $chosen, bool $carried): void
    {
        $tags = ContactTags::of(self::tags('#DECISION_MAKER'), [self::ACME => self::tags('#IT_SERVICES_FIRM')], new Reach(true, false, false, false), []);

        $this->assertSame($carried, $tags->carriesAll(TagSelection::of(explode(' ', $chosen))));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function selections(): iterable
    {
        yield 'its own' => ['#DECISION_MAKER', true];
        yield 'inherited' => ['#IT_SERVICES_FIRM', true];
        yield 'automatic' => ['#EMAIL', true];
        yield 'all three' => ['#DECISION_MAKER #IT_SERVICES_FIRM #EMAIL', true];
        yield 'one missing' => ['#IT_SERVICES_FIRM #PHONE', false];
        yield 'none carried' => ['#HR', false];
    }

    #[DataProvider('reaches')]
    public function testHowAContactIsReachedSetsItsAutomaticTags(Reach $reach, string $tags): void
    {
        $this->assertSame($tags, implode(' ', self::written($reach->automaticTags())));
    }

    /**
     * @return iterable<string, array{Reach, string}>
     */
    public static function reaches(): iterable
    {
        yield 'nothing' => [Reach::none(), ''];
        yield 'an e-mail' => [new Reach(true, false, false, false), '#EMAIL'];
        yield 'a landline' => [new Reach(false, true, false, false), '#PHONE'];
        yield 'a mobile' => [new Reach(false, true, true, false), '#PHONE #SMS'];
        yield 'a LinkedIn profile' => [new Reach(false, false, false, true), '#LINKEDIN'];
    }

    /**
     * @return list<Tag>
     */
    private static function tags(string ...$names): array
    {
        return array_values(array_map(Tag::written(...), $names));
    }

    /**
     * @param list<Tag> $tags
     *
     * @return list<string>
     */
    private static function written(array $tags): array
    {
        return array_map(static fn (Tag $tag): string => (string) $tag, $tags);
    }

    /**
     * @param list<InheritedTag> $inherited
     *
     * @return list<array{string, list<string>}>
     */
    private static function described(array $inherited): array
    {
        return array_map(static fn (InheritedTag $tag): array => [(string) $tag->tag, array_map(static fn (OrganizationId $organization): string => $organization->value, $tag->from)], $inherited);
    }

    /**
     * @param list<InheritedTag> $inherited
     *
     * @return list<string> the names of those set by where the organizations are
     */
    private static function geographic(array $inherited): array
    {
        return array_values(array_map(static fn (InheritedTag $tag): string => (string) $tag->tag, array_filter($inherited, static fn (InheritedTag $tag): bool => $tag->geographic)));
    }
}
