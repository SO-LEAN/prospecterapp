<?php

declare(strict_types=1);

namespace App\Prospecting\Directory;

use App\Shared\ServiceUnavailable;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\Prospecting\Domain\Port\EstablishmentDirectory;
use Prospecter\Core\SharedKernel\Domain\Company\InvalidSiret;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Countries;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * The French State's company directory (Recherche d'entreprises). It is free, needs no key, and takes a few requests a
 * second. It answers the companies with a similar name, the closest first. Each company comes with its establishments
 * that match the search, and its legal category (`nature_juridique`, INSEE's code). An establishment's activity is its
 * NAF code, because the directory gives no label.
 *
 * @see https://recherche-entreprises.api.gouv.fr/docs/
 */
final readonly class RechercheEntreprisesDirectory implements EstablishmentDirectory
{
    /** The administrative state of a closed establishment (`A` while it is active). */
    private const string CLOSED = 'F';
    /** A handful of proposals to choose from: several establishments of one company, or several companies. */
    private const int PROPOSITIONS = 10;
    private const int CLIENT_ERROR = 400;
    private const int TOO_MANY_REQUESTS = 429;
    private const int SERVER_ERROR = 500;
    /**
     * In seconds, both between two bytes and for the whole request. An organization's establishments take two
     * searches, each of up to two requests and one wait: 24 s at worst, under the API's timeout.
     */
    private const float TIMEOUT = 5.0;
    /** In seconds, before the second try at a search the directory rate limits without saying how long to wait. */
    private const float SHORT_DELAY = 1.0;
    /** In seconds, the longest delay the member waits for the second try at a search. */
    private const float LONGEST_DELAY = 2.0;
    /** For each city with arrondissements: its INSEE code, its first arrondissement's code, and their number. */
    private const array ARRONDISSEMENTS = ['75056' => [75101, 20], '69123' => [69381, 9], '13055' => [13201, 16]];
    /** The directory lists the French companies' establishments, so an establishment is in France unless it says otherwise. */
    private const string FRANCE = 'FR';
    /** The language of the directory's country names. */
    private const string FRENCH = 'fr';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire(env: 'APP_DIRECTORY_URL')]
        private string $searchUrl,
        private ClockInterface $clock,
    ) {
    }

    public function named(string $name): array
    {
        return $this->search($name);
    }

    public function namedIn(string $name, string $municipalityCode): array
    {
        return $this->search($name, ['code_commune' => implode(',', self::municipalitiesOf($municipalityCode))]);
    }

    /**
     * The directory searches a SIRET as it searches a name. It answers the establishment's company, with the
     * establishment among those that match.
     */
    public function withSiret(Siret $siret): ?Establishment
    {
        return array_find($this->search($siret->value), static fn (Establishment $establishment): bool => $establishment->siret->value === $siret->value);
    }

    /**
     * The directory places an establishment in Paris, Lyon or Marseille in its arrondissement. The geocoder finds such
     * a city as a whole when the address has no street, so the whole city stands for each of its arrondissements.
     *
     * @return list<string>
     */
    private static function municipalitiesOf(string $municipalityCode): array
    {
        if (!isset(self::ARRONDISSEMENTS[$municipalityCode])) {
            return [$municipalityCode];
        }

        [$first, $count] = self::ARRONDISSEMENTS[$municipalityCode];

        return array_map(strval(...), range($first, $first + $count - 1));
    }

    /**
     * @param array<string, string> $filters
     *
     * @return list<Establishment>
     */
    private function search(string $name, array $filters = []): array
    {
        $query = ['q' => $name, 'per_page' => self::PROPOSITIONS, 'limite_matching_etablissements' => self::PROPOSITIONS, ...$filters];

        return array_merge(...array_map(self::establishmentsOf(...), $this->companies($query)));
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<array<string, mixed>>
     */
    private function companies(array $query): array
    {
        $response = $this->request($query);
        $delay = $this->delayBeforeTryingAgain($response);

        if (null !== $delay) {
            $this->clock->sleep($delay);
            $response = $this->request($query);
        }

        $status = self::statusOf($response);

        if (self::isOutOfReach($status)) {
            throw ServiceUnavailable::directory(new \RuntimeException(sprintf('The directory answered %d', $status)));
        }

        return self::isRefused($status) ? [] : self::resultsOf($response);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function request(array $query): ResponseInterface
    {
        return $this->httpClient->request('GET', $this->searchUrl, ['query' => $query, 'timeout' => self::TIMEOUT, 'max_duration' => self::TIMEOUT]);
    }

    /**
     * In seconds. The directory limits the requests from a whole network, such as a public cloud's, so a search it
     * refuses for now gets one more try. Null for a search it did not rate limit, or that it asks to try again too
     * late for the member to wait.
     */
    private function delayBeforeTryingAgain(ResponseInterface $response): ?float
    {
        if (self::TOO_MANY_REQUESTS !== self::statusOf($response)) {
            return null;
        }

        $delay = $this->delayAskedBy($response);

        return $delay <= self::LONGEST_DELAY ? $delay : null;
    }

    /**
     * In seconds: what the directory's `Retry-After` asks, as a number of seconds or as a date, or else a short delay.
     */
    private function delayAskedBy(ResponseInterface $response): float
    {
        $retryAfter = $response->getHeaders(false)['retry-after'][0] ?? null;

        if (is_numeric($retryAfter)) {
            return (float) $retryAfter;
        }

        $date = null === $retryAfter ? false : strtotime($retryAfter);

        return false === $date ? self::SHORT_DELAY : (float) ($date - $this->clock->now()->getTimestamp());
    }

    /**
     * @return list<array<string, mixed>> the companies found. Each company has its name (`nom_complet`) and the
     *                                    establishments that match the search (`matching_etablissements`).
     */
    private static function resultsOf(ResponseInterface $response): array
    {
        try {
            return Typed::documents($response->toArray()['results']);
        } catch (DecodingExceptionInterface|TransportExceptionInterface $failure) {
            throw ServiceUnavailable::directory($failure);
        }
    }

    private static function statusOf(ResponseInterface $response): int
    {
        try {
            return $response->getStatusCode();
        } catch (TransportExceptionInterface $failure) {
            throw ServiceUnavailable::directory($failure);
        }
    }

    /**
     * A search that the directory refuses, such as a name of less than three letters, finds nothing.
     */
    private static function isRefused(int $status): bool
    {
        return $status >= self::CLIENT_ERROR;
    }

    private static function isOutOfReach(int $status): bool
    {
        return self::TOO_MANY_REQUESTS === $status || $status >= self::SERVER_ERROR;
    }

    /**
     * @param array<string, mixed> $company
     *
     * @return list<Establishment>
     */
    private static function establishmentsOf(array $company): array
    {
        $name = Typed::string($company['nom_complet']);
        $legalCategory = Typed::stringOrNull($company['nature_juridique'] ?? null);
        $headOffice = Typed::document($company['siege'] ?? []);

        return array_values(array_filter(array_map(
            static fn (array $establishment): ?Establishment => self::establishmentOf($name, $legalCategory, $establishment, self::countryOf($establishment, $headOffice)),
            Typed::documents($company['matching_etablissements']),
        )));
    }

    /**
     * The directory gives a country only to a head office abroad (`libelle_pays_etranger`), not to the establishments
     * it matches. Any other establishment is in France.
     *
     * @param array<string, mixed> $establishment
     * @param array<string, mixed> $headOffice
     */
    private static function countryOf(array $establishment, array $headOffice): ?string
    {
        $isTheHeadOffice = ($headOffice['siret'] ?? null) === $establishment['siret'];
        $abroad = $isTheHeadOffice ? Typed::stringOrNull($headOffice['libelle_pays_etranger'] ?? null) : null;

        return null === $abroad ? self::FRANCE : self::countryNamed($abroad);
    }

    /**
     * The directory names a country in French capitals without accents (`ETATS-UNIS`). Returns null for a name that no
     * country bears in French.
     */
    private static function countryNamed(string $name): ?string
    {
        return array_find_key(Countries::getNames(self::FRENCH), static fn (string $country): bool => self::comparable($country) === self::comparable($name));
    }

    private static function comparable(string $name): string
    {
        return (string) transliterator_transliterate('Latin-ASCII; Upper', $name);
    }

    /**
     * Returns null for an establishment whose SIRET fails its check digit, because an organization could not record it.
     *
     * @param array<string, mixed> $establishment
     */
    private static function establishmentOf(string $name, ?string $legalCategory, array $establishment, ?string $country): ?Establishment
    {
        try {
            $siret = new Siret(Typed::string($establishment['siret']));
        } catch (InvalidSiret) {
            return null;
        }

        return new Establishment($siret, $name, self::addressOf($establishment, $country), Typed::stringOrNull($establishment['activite_principale']), self::CLOSED === $establishment['etat_administratif'], Typed::stringOrNull($establishment['commune']), $legalCategory);
    }

    /**
     * The directory writes an address on one line: its street, its postal code, its city, and possibly CEDEX. It gives
     * the postal code and the city apart, so the street is what comes before the postal code.
     *
     * @param array<string, mixed> $establishment
     */
    private static function addressOf(array $establishment, ?string $country): Address
    {
        $line = Typed::string($establishment['adresse']);
        $postalCode = Typed::stringOrNull($establishment['code_postal'] ?? null);
        $city = Typed::stringOrNull($establishment['libelle_commune'] ?? null);

        return new Address(self::streetOf($line, $postalCode), $postalCode, $city, $country);
    }

    /**
     * Returns null for an address that starts with its postal code, and the whole line for one that does not hold it.
     */
    private static function streetOf(string $line, ?string $postalCode): ?string
    {
        $end = null === $postalCode ? false : strrpos(' '.$line.' ', ' '.$postalCode.' ');

        if (false === $end) {
            return $line;
        }

        $street = trim(substr($line, 0, $end));

        return '' === $street ? null : $street;
    }
}
