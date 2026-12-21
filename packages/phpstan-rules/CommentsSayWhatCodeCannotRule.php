<?php

declare(strict_types=1);

namespace Prospecter\PHPStan;

use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\EnumCase;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Node\VirtualNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Agents copy the comments they read, so prose spread to nearly every line until a machine refused it.
 *
 * @implements Rule<Stmt>
 */
final class CommentsSayWhatCodeCannotRule implements Rule
{
    private const string MEMBER_PROSE = 'A member\'s comment holds annotations only: a name says what the code does (docs/architecture/clean-code.md).';

    private const string CLASS_PROSE = 'A class\'s comment says why in three lines of prose at most (docs/architecture/clean-code.md).';

    private const string BODY = 'A comment in a body says why in one line, just above the line it explains (docs/architecture/clean-code.md).';

    private const string ADR = 'Only a class\'s comment cites a decision record (docs/architecture/clean-code.md).';

    private const string RECORD = '/\bADRs? \d+/';

    private const int CLASS_PROSE_LINES = 3;

    private const int BODY_PROSE_LINES = 1;

    private const array MEMBERS = [ClassMethod::class, Property::class, ClassConst::class, EnumCase::class, Function_::class];

    public function getNodeType(): string
    {
        return Stmt::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof ClassLike => $this->classRefusals($node),
            $this->isAMember($node) => $this->memberRefusals($this->membersOf($node)),
            $this->isInABody($node, $scope) => $this->bodyRefusals($node),
            default => [],
        };
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function classRefusals(ClassLike $class): array
    {
        return $this->proseLinesOf($class) > self::CLASS_PROSE_LINES ? [$this->refusal(self::CLASS_PROSE, 'classProse', $class)] : [];
    }

    /**
     * @param list<Node> $members
     *
     * @return list<IdentifierRuleError>
     */
    private function memberRefusals(array $members): array
    {
        return [
            ...$this->refusals(self::MEMBER_PROSE, 'memberProse', array_filter($members, fn (Node $member): bool => $this->proseLinesOf($member) > 0)),
            ...$this->refusals(self::ADR, 'adr', array_filter($members, $this->citesARecord(...))),
        ];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function bodyRefusals(Stmt $statement): array
    {
        return [
            ...$this->saysWhyInOneLineJustAbove($statement) ? [] : [$this->refusal(self::BODY, 'body', $statement)],
            ...$this->citesARecord($statement) ? [$this->refusal(self::ADR, 'adr', $statement)] : [],
        ];
    }

    private function isAMember(Stmt $statement): bool
    {
        return array_any(self::MEMBERS, static fn (string $member): bool => $statement instanceof $member);
    }

    private function isInABody(Stmt $statement, Scope $scope): bool
    {
        // PHPStan's own nodes for a function repeat the function's comments
        return !$statement instanceof VirtualNode && (null !== $scope->getFunction() || $scope->isInAnonymousFunction());
    }

    /**
     * @return list<Node>
     */
    private function membersOf(Stmt $statement): array
    {
        $parameters = $statement instanceof ClassMethod || $statement instanceof Function_ ? $statement->params : [];

        return [$statement, ...$parameters];
    }

    private function saysWhyInOneLineJustAbove(Stmt $statement): bool
    {
        $withProse = array_filter($statement->getComments(), fn (Comment $comment): bool => $this->proseLinesIn($comment) > 0);

        return array_sum(array_map($this->proseLinesIn(...), $withProse)) <= self::BODY_PROSE_LINES
            && array_all($withProse, static fn (Comment $comment): bool => $comment->getEndLine() === $statement->getStartLine() - 1);
    }

    private function citesARecord(Node $node): bool
    {
        return array_any($node->getComments(), static fn (Comment $comment): bool => 1 === preg_match(self::RECORD, $comment->getText()));
    }

    private function proseLinesOf(Node $node): int
    {
        return array_sum(array_map($this->proseLinesIn(...), $node->getComments()));
    }

    private function proseLinesIn(Comment $comment): int
    {
        $prose = 0;
        $followsAnAnnotation = false;
        foreach (explode("\n", $comment->getText()) as $line) {
            $text = trim($line, " \t/*#");
            if (str_starts_with($text, '@')) {
                $followsAnAnnotation = true;
            } elseif ('' === $text) {
                $followsAnAnnotation = false;
            } elseif (!$followsAnAnnotation) {
                ++$prose;
            }
        }

        return $prose;
    }

    /**
     * @param array<Node> $commented
     *
     * @return list<IdentifierRuleError>
     */
    private function refusals(string $message, string $kind, array $commented): array
    {
        return array_values(array_map(fn (Node $node): IdentifierRuleError => $this->refusal($message, $kind, $node), $commented));
    }

    private function refusal(string $message, string $kind, Node $commented): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier('prospecter.comment.'.$kind)->line($commented->getStartLine())->build();
    }
}
