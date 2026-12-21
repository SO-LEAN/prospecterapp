<?php

declare(strict_types=1);

namespace Tests\Core\PHPStan;

use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Prospecter\PHPStan\CommentsSayWhatCodeCannotRule;

/**
 * @extends RuleTestCase<CommentsSayWhatCodeCannotRule>
 */
final class CommentsSayWhatCodeCannotRuleTest extends RuleTestCase
{
    private const string MEMBER_PROSE = 'A member\'s comment holds annotations only: a name says what the code does (docs/architecture/clean-code.md).';

    private const string CLASS_PROSE = 'A class\'s comment says why in three lines of prose at most (docs/architecture/clean-code.md).';

    private const string BODY = 'A comment in a body says why in one line, just above the line it explains (docs/architecture/clean-code.md).';

    private const string ADR = 'Only a class\'s comment cites a decision record (docs/architecture/clean-code.md).';

    private const string FIXTURES = __DIR__.'/../../../phpstan-rules/fixtures/src/comments/';

    protected function getRule(): Rule
    {
        return new CommentsSayWhatCodeCannotRule();
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function membersWithProse(): iterable
    {
        yield 'a method' => ['prose-on-a-member.php', 10];
        yield 'a method, in two lines' => ['two-lines-on-a-method.php', 11];
        yield 'a property, in a line comment' => ['prose-on-a-property.php', 8];
        yield 'a constant' => ['prose-on-a-constant.php', 8];
        yield 'an enum case, in a block comment' => ['prose-on-an-enum-case.php', 8];
        yield 'a function' => ['prose-on-a-function.php', 8];
        yield 'a parameter' => ['prose-on-a-promoted-parameter.php', 9];
    }

    #[DataProvider('membersWithProse')]
    public function testProseOnAMemberIsRefused(string $fixture, int $line): void
    {
        $this->analyse([self::FIXTURES.$fixture], [[self::MEMBER_PROSE, $line]]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function acceptedComments(): iterable
    {
        yield 'a member\'s annotations' => ['annotations-on-a-member.php'];
        yield 'a tool directive above a member' => ['directive-on-a-member.php'];
        yield 'a tool directive after a hash' => ['hash-directive-on-a-member.php'];
        yield 'a class\'s three lines of prose, citing an ADR' => ['three-lines-on-a-class.php'];
        yield 'one line just above a statement' => ['one-line-in-a-body.php'];
        yield 'an annotation in a body' => ['annotation-in-a-body.php'];
        yield 'tool directives at the end of a line and after a brace' => ['directives-in-a-body.php'];
    }

    #[DataProvider('acceptedComments')]
    public function testACommentThatSaysWhatTheCodeCannotIsAccepted(string $fixture): void
    {
        $this->analyse([self::FIXTURES.$fixture], []);
    }

    public function testAnAnnotationsTextGoesOnUntilABlankLine(): void
    {
        $this->analyse([self::FIXTURES.'annotation-texts.php'], [[self::MEMBER_PROSE, 20]]);
    }

    public function testAClassWithMoreThanThreeLinesOfProseIsRefused(): void
    {
        $this->analyse([self::FIXTURES.'four-lines-on-a-class.php'], [[self::CLASS_PROSE, 13]]);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function commentsOutOfPlaceInABody(): iterable
    {
        yield 'two lines' => ['two-lines-in-a-body.php', 11];
        yield 'a blank line apart' => ['apart-in-a-body.php', 11];
        yield 'two lines in a closure' => ['two-lines-in-a-closure.php', 8];
    }

    #[DataProvider('commentsOutOfPlaceInABody')]
    public function testACommentInABodyIsOneLineJustAbove(string $fixture, int $line): void
    {
        $this->analyse([self::FIXTURES.$fixture], [[self::BODY, $line]]);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function recordsCitedOutOfAClass(): iterable
    {
        yield 'in a member\'s annotation' => ['adr-on-a-member.php', 10];
        yield 'in a body' => ['adr-in-a-body.php', 10];
    }

    #[DataProvider('recordsCitedOutOfAClass')]
    public function testOnlyAClassCitesADecisionRecord(string $fixture, int $line): void
    {
        $this->analyse([self::FIXTURES.$fixture], [[self::ADR, $line]]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusalsByKind(): iterable
    {
        yield 'a member\'s prose' => ['prose-on-a-member.php', 'prospecter.comment.memberProse'];
        yield 'a class\'s prose' => ['four-lines-on-a-class.php', 'prospecter.comment.classProse'];
        yield 'a body\'s comment' => ['two-lines-in-a-body.php', 'prospecter.comment.body'];
        yield 'a record cited in a body' => ['adr-in-a-body.php', 'prospecter.comment.adr'];
        yield 'a record cited on a member' => ['adr-on-a-member.php', 'prospecter.comment.adr'];
    }

    #[DataProvider('refusalsByKind')]
    public function testARefusalIsIdentifiedByItsKind(string $fixture, string $identifier): void
    {
        $identifiers = array_map(static fn (Error $error): ?string => $error->getIdentifier(), $this->gatherAnalyserErrors([self::FIXTURES.$fixture]));

        self::assertSame([$identifier], $identifiers);
    }
}
