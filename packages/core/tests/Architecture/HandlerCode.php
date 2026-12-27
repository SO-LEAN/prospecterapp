<?php

declare(strict_types=1);

namespace Tests\Core\Architecture;

/**
 * A handler's code, read with PHP's tokenizer: the bodies of its loops, and the bodies of its methods.
 */
final readonly class HandlerCode
{
    /**
     * @param list<\PhpToken>       $tokens
     * @param array<string, string> $methods each method's body, by its name
     */
    private function __construct(private array $tokens, private array $methods)
    {
    }

    /**
     * @param class-string $class
     */
    public static function of(string $class): self
    {
        $file = (string) new \ReflectionClass($class)->getFileName();
        $tokens = array_values(array_filter(\PhpToken::tokenize((string) file_get_contents($file)), static fn (\PhpToken $token): bool => !$token->isIgnorable()));

        return new self($tokens, self::methodsIn($tokens));
    }

    /**
     * @return list<string> the body of each `foreach`, as code
     */
    public function loopBodies(): array
    {
        $bodies = [];

        foreach ($this->tokens as $index => $token) {
            if ($token->is(\T_FOREACH)) {
                $bodies[] = self::blockAfter($this->tokens, $index);
            }
        }

        return $bodies;
    }

    /**
     * The body of each method of the class, one after the other.
     */
    public function whole(): string
    {
        return implode('', $this->methods);
    }

    /**
     * The code, followed by the body of each method of the class it calls, and of the methods those call.
     */
    public function withTheMethodsItCalls(string $code): string
    {
        $seen = [];
        $pending = [$code];
        $all = '';

        while ([] !== $pending) {
            $next = array_shift($pending);
            $all .= $next;
            preg_match_all('/\$this->(\w+)\(/', $next, $calls);

            foreach (array_diff(array_intersect($calls[1], array_keys($this->methods)), $seen) as $method) {
                $seen[] = $method;
                $pending[] = $this->methods[$method];
            }
        }

        return $all;
    }

    /**
     * @param list<\PhpToken> $tokens
     *
     * @return array<string, string>
     */
    private static function methodsIn(array $tokens): array
    {
        $methods = [];

        foreach ($tokens as $index => $token) {
            if ($token->is(\T_FUNCTION) && isset($tokens[$index + 1]) && $tokens[$index + 1]->is(\T_STRING)) {
                $methods[$tokens[$index + 1]->text] = self::blockAfter($tokens, $index);
            }
        }

        return $methods;
    }

    /**
     * The code between the first `{` after the token and its matching `}`.
     *
     * @param list<\PhpToken> $tokens
     */
    private static function blockAfter(array $tokens, int $start): string
    {
        $depth = 0;
        $code = '';

        for ($index = $start + 1; $index < count($tokens); ++$index) {
            $text = $tokens[$index]->text;
            $depth += match ($text) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };
            $code .= 0 < $depth ? $text : '';

            if ('}' === $text && 0 === $depth) {
                return $code;
            }
        }

        return $code;
    }
}
