<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

/**
 * A web page's address, as a browser opens it. A pasted address loses its surrounding spaces, and gets `https://`
 * when it has no scheme.
 */
final readonly class WebAddress
{
    private const string PATTERN = '~^(?:https?://)?[\p{L}\p{N}-]+(?:\.[\p{L}\p{N}-]+)+(?::\d+)?(?:[/?#]\S*)?$~iu';
    private const string SCHEME = '~^https?://~i';
    private const string WITHOUT_SCHEME = 'https://';

    private function __construct(public string $value)
    {
    }

    /**
     * @param string $field the field the text was given in, which a refusal names
     *
     * @throws NotAWebAddress
     */
    public static function pasted(string $text, string $field): self
    {
        $pasted = trim($text);

        if (1 !== preg_match(self::PATTERN, $pasted)) {
            throw NotAWebAddress::of($text, $field);
        }

        return new self(1 === preg_match(self::SCHEME, $pasted) ? $pasted : self::WITHOUT_SCHEME.$pasted);
    }
}
