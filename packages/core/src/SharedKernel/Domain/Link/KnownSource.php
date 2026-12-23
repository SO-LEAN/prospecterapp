<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

enum KnownSource: string
{
    case LinkedInProfile = 'linkedInProfile';
    case LinkedInCompany = 'linkedInCompany';
    case Malt = 'malt';
    case WelcomeToTheJungle = 'welcomeToTheJungle';

    private const string LINKEDIN = '(?:[a-z]{2,3}\.)?linkedin\.com';
    private const string IDENTIFIER = '(?<identifier>[^/?#\s]+)';

    public function designates(): Designated
    {
        return match ($this) {
            self::LinkedInProfile, self::Malt => Designated::Person,
            self::LinkedInCompany, self::WelcomeToTheJungle => Designated::Organization,
        };
    }

    /**
     * @param string $address in lower case, without its scheme or `www.`
     */
    public function identifierIn(string $address): ?string
    {
        return 1 === preg_match(sprintf('~^%s/%s%s~', $this->site(), $this->page(), self::IDENTIFIER), $address, $page) ? $page['identifier'] : null;
    }

    /**
     * @param string $address in lower case, without its scheme or `www.`
     */
    public function hosts(string $address): bool
    {
        return 1 === preg_match(sprintf('~^%s(?:[:/?#]|$)~', $this->site()), $address);
    }

    private function site(): string
    {
        return match ($this) {
            self::LinkedInProfile, self::LinkedInCompany => self::LINKEDIN,
            self::Malt => 'malt\.fr',
            self::WelcomeToTheJungle => 'welcometothejungle\.com',
        };
    }

    private function page(): string
    {
        return match ($this) {
            self::LinkedInProfile => 'in/',
            self::LinkedInCompany => 'company/',
            self::Malt => 'profile/',
            self::WelcomeToTheJungle => '[a-z]{2}/companies/',
        };
    }
}
