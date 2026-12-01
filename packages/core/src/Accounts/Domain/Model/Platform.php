<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Link\NotAWebAddress;
use Prospecter\Core\SharedKernel\Domain\Link\WebAddress;

/**
 * A prospecting platform a member opens from the application: LinkedIn, Malt, Collective.work, Free-Work… Any web
 * address is one, a site's home page as well as a search.
 */
final readonly class Platform
{
    private const string FIELD = 'platforms';
    private const string SCHEME_WWW_AND_WHAT_FOLLOWS_THE_HOST = '~^https?://(?:www\.)?([^:/?#]+).*$~s';

    private function __construct(public string $address)
    {
    }

    /**
     * @throws NotAWebAddress
     */
    public static function at(string $address): self
    {
        return new self(WebAddress::pasted($address, self::FIELD)->value);
    }

    /**
     * The platform's domain name, without `www.`: its name when the application knows no mark for it.
     */
    public function host(): string
    {
        return (string) preg_replace(self::SCHEME_WWW_AND_WHAT_FOLLOWS_THE_HOST, '$1', mb_strtolower($this->address));
    }
}
