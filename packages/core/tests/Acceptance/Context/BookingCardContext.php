<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Booking\Application\BookingPage\ConsultMyBookingPage\ConsultMyBookingPage;
use Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard\ConsultPublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Tests\Core\Acceptance\Expect;

/**
 * The preview card that a link preview robot reads from the signed-in member's public link (#558).
 */
final class BookingCardContext implements Context
{
    use SharesTheScenario;

    private const array CHANNELS = ['Appel' => 'call', 'Visio' => 'videoCall'];

    private ?PublicBookingCard $card = null;

    #[When('un robot d\'aperçu lit mon lien public')]
    #[Given('un robot d\'aperçu a lu mon lien public')]
    public function aPreviewRobotReadsMyPublicLink(): void
    {
        $this->aPreviewRobotReadsThePublicLink($this->myCode());
    }

    #[When('un robot d\'aperçu lit le lien public :code')]
    public function aPreviewRobotReadsThePublicLink(string $code): void
    {
        $this->card = $this->application->consultPublicBookingCard(new ConsultPublicBookingCard($code));
    }

    #[Then('la carte présente :name de :organization, avec la photo :picture')]
    public function theCardPresents(string $name, string $organization, string $picture): void
    {
        $host = $this->card?->host;
        Expect::same([$name, $organization, $picture], [trim(sprintf('%s %s', $host?->firstName, $host?->lastName)), $host?->organization, $host?->pictureUrl]);
    }

    #[Then('la carte montre le logo :logo')]
    public function theCardShowsTheLogo(string $logo): void
    {
        Expect::same($logo, $this->card?->host?->organizationLogoUrl);
    }

    #[Then('/^elle annonce des créneaux de (?<minutes>\d+) minutes, par (?<channels>.+)$/u')]
    public function itAnnounces(int $minutes, string $channels): void
    {
        $expected = array_map(static fn (string $label): string => self::CHANNELS[$label], explode(', ', $channels));
        Expect::same([true, $minutes, $expected], [$this->card?->open, $this->card?->slotMinutes, $this->card?->channels]);
    }

    /**
     * A link that offers nothing names nobody: the API then shows the site's card.
     */
    #[Then('la carte est celle du site')]
    public function theCardIsTheSites(): void
    {
        Expect::same(['open' => false, 'host' => null, 'channels' => [], 'slotMinutes' => null], null === $this->card ? null : get_object_vars($this->card));
    }

    private function myCode(): string
    {
        $page = $this->application->consultMyBookingPage(new ConsultMyBookingPage($this->application->signedIn(), $this->application->readerClock()->getName(), $this->application->now()));

        return $page->code ?? '';
    }
}
