<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

final readonly class ExternalReference
{
    private const string FIELD = 'links';
    private const string SCHEME_AND_WWW = '~^(?:https?://)?(?:www\.)?~';
    private const string QUERY_FRAGMENT_AND_FINAL_SLASH = '~(?:[?#].*)?$~';
    private const string HOST = '~^[^/]+~';

    private function __construct(public string $source, public string $identifier, public string $address)
    {
    }

    /**
     * @throws NotAWebAddress|ReferenceOfAnotherKind|UnrecognizedPage
     */
    public static function designating(string $address, Designated $designated): self
    {
        $opened = WebAddress::pasted($address, self::FIELD)->value;
        $bare = (string) preg_replace(self::SCHEME_AND_WWW, '', mb_strtolower($opened));

        foreach (KnownSource::cases() as $source) {
            $identifier = $source->identifierIn($bare);

            if (null !== $identifier) {
                return self::ofAKnownSource($source, $identifier, $opened, $designated);
            }
        }

        return self::ofAnUnknownSource($bare, $opened);
    }

    public static function restored(string $source, string $identifier, string $address): self
    {
        return new self($source, $identifier, $address);
    }

    /**
     * When today's rules refuse the address, the reference stays as it is, so that a saved reference keeps its value.
     */
    public function recognizedAgain(Designated $designated): self
    {
        try {
            return self::designating($this->address, $designated);
        } catch (NotAWebAddress|ReferenceOfAnotherKind|UnrecognizedPage) {
            return $this;
        }
    }

    public function key(): string
    {
        return sprintf('%s#%s', $this->source, $this->identifier);
    }

    /**
     * @throws ReferenceOfAnotherKind
     */
    private static function ofAKnownSource(KnownSource $source, string $identifier, string $address, Designated $designated): self
    {
        if ($source->designates() !== $designated) {
            throw ReferenceOfAnotherKind::from($source);
        }

        return new self($source->value, $identifier, $address);
    }

    /**
     * @throws UnrecognizedPage
     */
    private static function ofAnUnknownSource(string $bare, string $address): self
    {
        $identifier = rtrim((string) preg_replace(self::QUERY_FRAGMENT_AND_FINAL_SLASH, '', $bare), '/');
        $host = 1 === preg_match(self::HOST, $identifier, $match) ? $match[0] : $identifier;

        if (array_any(KnownSource::cases(), static fn (KnownSource $source): bool => $source->hosts($bare))) {
            throw UnrecognizedPage::on($host);
        }

        return new self($host, $identifier, $address);
    }
}
