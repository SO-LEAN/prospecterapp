<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Directory\RechercheEntreprisesDirectory;
use App\Shared\ServiceUnavailable;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The directory of the companies of the French State (recherche-entreprises.api.gouv.fr) as it answers, learnt on the
 * service itself: the companies whose name resembles, each with the establishments matching the search.
 */
class RechercheEntreprisesDirectoryTest extends TestCase
{
    private const string SEARCH_URL = 'https://directory.test/search';
    private const string NOW = '2026-12-07 19:25:41';

    public function testAnEstablishmentIsListedWithTheNameOfItsCompany(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies(self::company('ACME', self::establishment('55210055400021', '17 RUE DOCTEUR BOUCHUT 69003 LYON', '69383', closed: true))))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertEquals([new Establishment(new Siret('55210055400021'), 'ACME', new Address('17 RUE DOCTEUR BOUCHUT', '69003', 'LYON', 'FR'), '62.02A', true, '69383')], $directory->named('ACME'));
    }

    public function testAnEstablishmentIsFoundByItsSiret(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies(self::company('ACME', self::establishment('55210055400021', '17 RUE DOCTEUR BOUCHUT 69003 LYON', '69383'))))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertEquals(new Establishment(new Siret('55210055400021'), 'ACME', new Address('17 RUE DOCTEUR BOUCHUT', '69003', 'LYON', 'FR'), '62.02A', false, '69383'), $directory->withSiret(new Siret('55210055400021')));
    }

    public function testAnEstablishmentHasItsCompanysLegalCategory(): void
    {
        $company = self::company('SAFRAN', self::establishment('56208213000013', '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS', '75115'));
        $company['nature_juridique'] = '5599';
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies($company))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertSame('5599', $directory->named('SAFRAN')[0]->legalCategory);
    }

    public function testAnotherEstablishmentOfTheCompanyIsNotTheOneWithTheSiret(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies(self::company('ACME', self::establishment('55210055400013', '1 RUE DE LA PAIX 75002 PARIS', '75102'))))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertNull($directory->withSiret(new Siret('55210055400021')));
    }

    public function testAnEstablishmentIsSearchedByItsSiret(): void
    {
        $asked = [];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(static function (string $method, string $url) use (&$asked): JsonMockResponse {
            $asked[] = $url;

            return new JsonMockResponse(self::companies());
        }), self::SEARCH_URL, new MockClock(self::NOW));

        $directory->withSiret(new Siret('55210055400021'));

        $this->assertSame([self::SEARCH_URL.'?q=55210055400021&per_page=10&limite_matching_etablissements=10'], $asked);
    }

    #[DataProvider('countriesAbroad')]
    public function testAHeadOfficeAbroadIsInTheCountryTheDirectoryNames(string $name, ?string $country): void
    {
        $company = self::company('GOOGLE IRELAND LIMITED', ['siret' => '79976916100016', 'adresse' => 'GORDON HOUSE BARROW STREET DUBLIN', 'commune' => null, 'activite_principale' => '73.11Z', 'etat_administratif' => 'A']);
        $company['siege'] = ['siret' => '79976916100016', 'libelle_pays_etranger' => $name];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies($company))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertEquals(new Address('GORDON HOUSE BARROW STREET DUBLIN', null, null, $country), $directory->named('GOOGLE IRELAND')[0]->address);
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function countriesAbroad(): iterable
    {
        yield 'a country named as in French' => ['IRLANDE', 'IE'];
        yield 'a country whose French name has an accent' => ['ETATS-UNIS', 'US'];
        yield 'a name no country bears' => ['ATLANTIDE', null];
    }

    public function testAnEstablishmentInFranceOfACompanyAbroadIsInFrance(): void
    {
        $company = self::company('GOOGLE IRELAND LIMITED', self::establishment('79976916100024', '8 RUE DE LONDRES 75009 PARIS', '75109'));
        $company['siege'] = ['siret' => '79976916100016', 'libelle_pays_etranger' => 'IRLANDE'];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies($company))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertEquals(new Address('8 RUE DE LONDRES', '75009', 'PARIS', 'FR'), $directory->named('GOOGLE IRELAND')[0]->address);
    }

    #[DataProvider('addresses')]
    public function testAnEstablishmentsStreetIsItsAddressBeforeItsPostalCode(string $address, ?string $postalCode, ?string $city, Address $expected): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies(self::company('ACME', ['siret' => '55210055400021', 'adresse' => $address, 'code_postal' => $postalCode, 'libelle_commune' => $city, 'commune' => '69383', 'activite_principale' => '62.02A', 'etat_administratif' => 'A'])))), self::SEARCH_URL, new MockClock(self::NOW));

        $found = $directory->named('ACME')[0]->address;

        $this->assertSame([$expected->street, $expected->postalCode, $expected->city], [$found->street, $found->postalCode, $found->city]);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string, Address}>
     */
    public static function addresses(): iterable
    {
        yield 'a street, then its postal code and its city' => ['17 RUE DOCTEUR BOUCHUT 69003 LYON', '69003', 'LYON', new Address('17 RUE DOCTEUR BOUCHUT', '69003', 'LYON')];
        yield 'a post office box, then CEDEX after its city' => ['BP 10 67000 STRASBOURG CEDEX', '67000', 'STRASBOURG', new Address('BP 10', '67000', 'STRASBOURG')];
        yield 'a number in the street like its postal code' => ['69003 CHEMIN DES VIGNES 69003 LYON', '69003', 'LYON', new Address('69003 CHEMIN DES VIGNES', '69003', 'LYON')];
        yield 'an address without its postal code' => ['LIEU DIT LES CHAMPS', '01000', 'BOURG', new Address('LIEU DIT LES CHAMPS', '01000', 'BOURG')];
        yield 'an establishment abroad, without a postal code' => ['12 KINGS ROAD LONDON', null, null, new Address('12 KINGS ROAD LONDON')];
        yield 'only a postal code and a city' => ['69003 LYON', '69003', 'LYON', new Address(null, '69003', 'LYON')];
    }

    public function testAnEstablishmentWhoseSiretFailsItsKeyIsLeftOut(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(self::companies(self::company(
            'ACME',
            self::establishment('55210055400014', '1 RUE DE LA PAIX 75002 PARIS', '75102'),
            self::establishment('55210055400021', '17 RUE DOCTEUR BOUCHUT 69003 LYON', '69383'),
        )))), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertSame(['55210055400021'], array_map(static fn (Establishment $establishment): string => $establishment->siret->value, $directory->named('ACME')));
    }

    public function testTheSearchAsksTenCompaniesWithTenEstablishmentsEach(): void
    {
        $asked = [];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(static function (string $method, string $url) use (&$asked): JsonMockResponse {
            $asked[] = $url;

            return new JsonMockResponse(self::companies());
        }), self::SEARCH_URL, new MockClock(self::NOW));

        $directory->named('ACME');

        $this->assertSame([self::SEARCH_URL.'?q=ACME&per_page=10&limite_matching_etablissements=10'], $asked);
    }

    public function testARequestLastsFiveSecondsAtMost(): void
    {
        $durations = [];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(static function (string $method, string $url, array $options) use (&$durations): JsonMockResponse {
            $durations[] = $options['max_duration'];

            return new JsonMockResponse(self::companies());
        }), self::SEARCH_URL, new MockClock(self::NOW));

        $directory->named('ACME');

        $this->assertSame([5.0], $durations);
    }

    public function testTheSearchInAMunicipalityFiltersByItsCode(): void
    {
        $asked = [];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(static function (string $method, string $url) use (&$asked): JsonMockResponse {
            $asked[] = $url;

            return new JsonMockResponse(self::companies(self::company('ACME', self::establishment('55210055400021', '17 RUE DOCTEUR BOUCHUT 69003 LYON', '69383'))));
        }), self::SEARCH_URL, new MockClock(self::NOW));

        $found = $directory->namedIn('ACME', '69383');

        $this->assertSame([self::SEARCH_URL.'?q=ACME&per_page=10&limite_matching_etablissements=10&code_commune=69383'], $asked);
        $this->assertCount(1, $found);
    }

    public function testASearchTheDirectoryRefusesFindsNothing(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(new JsonMockResponse(['erreur' => 'Veuillez indiquer au moins 3 caractères.'], ['http_code' => 400])), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertSame([], $directory->named('AB'));
    }

    #[DataProvider('citiesOfArrondissements')]
    public function testACityOfArrondissementsIsSearchedInEachOfThemAnyOtherAsItIs(string $city, string $arrondissements): void
    {
        $asked = [];
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient(static function (string $method, string $url) use (&$asked): JsonMockResponse {
            $asked[] = urldecode((string) parse_url($url, PHP_URL_QUERY));

            return new JsonMockResponse(self::companies());
        }), self::SEARCH_URL, new MockClock(self::NOW));

        $directory->namedIn('ACME', $city);

        $this->assertSame(['q=ACME&per_page=10&limite_matching_etablissements=10&code_commune='.$arrondissements], $asked);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function citiesOfArrondissements(): iterable
    {
        yield 'Paris' => ['75056', '75101,75102,75103,75104,75105,75106,75107,75108,75109,75110,75111,75112,75113,75114,75115,75116,75117,75118,75119,75120'];
        yield 'Lyon' => ['69123', '69381,69382,69383,69384,69385,69386,69387,69388,69389'];
        yield 'a municipality of Corsica, the city of no arrondissement' => ['2A004', '2A004'];
        yield 'Marseille' => ['13055', '13201,13202,13203,13204,13205,13206,13207,13208,13209,13210,13211,13212,13213,13214,13215,13216'];
    }

    public function testASearchTheDirectoryRateLimitsIsTriedAgain(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient([
            new MockResponse('', ['http_code' => 429]),
            new JsonMockResponse(self::companies(self::company('ACME', self::establishment('55210055400021', '17 RUE DOCTEUR BOUCHUT 69003 LYON', '69383')))),
        ]), self::SEARCH_URL, new MockClock(self::NOW));

        $this->assertEquals([new Establishment(new Siret('55210055400021'), 'ACME', new Address('17 RUE DOCTEUR BOUCHUT', '69003', 'LYON', 'FR'), '62.02A', false, '69383')], $directory->named('ACME'));
    }

    #[DataProvider('delaysOfTwoSeconds')]
    public function testTheSecondTryWaitsTheDelayTheDirectoryAsks(string $retryAfter): void
    {
        $clock = new MockClock(self::NOW);
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient([new MockResponse('', ['http_code' => 429, 'response_headers' => ['Retry-After' => $retryAfter]]), new JsonMockResponse(self::companies())]), self::SEARCH_URL, $clock);

        $directory->named('ACME');

        $this->assertEquals(new MockClock(self::NOW)->now()->modify('+2 seconds'), $clock->now());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function delaysOfTwoSeconds(): iterable
    {
        yield 'in seconds' => ['2'];
        yield 'as a date' => ['Mon, 07 Dec 2026 19:25:43 GMT'];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('noDelayReadable')]
    public function testWithoutADelayItCanReadTheSecondTryWaitsASecond(array $headers): void
    {
        $clock = new MockClock(self::NOW);
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient([new MockResponse('', ['http_code' => 429, 'response_headers' => $headers]), new JsonMockResponse(self::companies())]), self::SEARCH_URL, $clock);

        $directory->named('ACME');

        $this->assertEquals(new MockClock(self::NOW)->now()->modify('+1 second'), $clock->now());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function noDelayReadable(): iterable
    {
        yield 'no delay' => [[]];
        yield 'a delay neither in seconds nor a date' => [['Retry-After' => 'later']];
    }

    #[DataProvider('delaysOverTwoSeconds')]
    public function testADelayOfMoreThanTwoSecondsIsNotWaitedForASecondTry(string $retryAfter): void
    {
        $clock = new MockClock(self::NOW);
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient([new MockResponse('', ['http_code' => 429, 'response_headers' => ['Retry-After' => $retryAfter]]), new JsonMockResponse(self::companies())]), self::SEARCH_URL, $clock);

        try {
            $directory->named('ACME');
            $this->fail('The directory was expected out of reach');
        } catch (ServiceUnavailable $unavailable) {
            $this->assertEquals(['directoryUnreachable', new MockClock(self::NOW)->now()], [$unavailable->reason, $clock->now()]);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function delaysOverTwoSeconds(): iterable
    {
        yield 'in seconds' => ['3'];
        yield 'as a date' => ['Mon, 07 Dec 2026 19:25:44 GMT'];
    }

    public function testADirectoryThatRateLimitsTheSecondTryMakesTheSearchUnavailable(): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient([new MockResponse('', ['http_code' => 429]), new MockResponse('', ['http_code' => 429])]), self::SEARCH_URL, new MockClock(self::NOW));

        try {
            $directory->named('ACME');
            $this->fail('The directory was expected out of reach');
        } catch (ServiceUnavailable $unavailable) {
            $this->assertSame('directoryUnreachable', $unavailable->reason);
        }
    }

    #[DataProvider('outOfReach')]
    public function testADirectoryOutOfReachMakesTheSearchUnavailable(MockResponse $answer): void
    {
        $directory = new RechercheEntreprisesDirectory(new MockHttpClient($answer), self::SEARCH_URL, new MockClock(self::NOW));

        try {
            $directory->named('ACME');
            $this->fail('The directory was expected out of reach');
        } catch (ServiceUnavailable $unavailable) {
            $this->assertSame('directoryUnreachable', $unavailable->reason);
        }
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function outOfReach(): iterable
    {
        yield 'failing' => [new MockResponse('', ['http_code' => 503])];
        yield 'not answering' => [new MockResponse('', ['error' => 'The directory does not answer'])];
        yield 'answering no JSON' => [new MockResponse('<html>Maintenance</html>')];
        yield 'breaking off its answer' => [new MockResponse((static function (): \Generator {
            yield '{"results": [';

            throw new \RuntimeException('The connection broke off');
        })())];
    }

    /**
     * @param array<string, mixed> ...$companies
     *
     * @return array<string, mixed>
     */
    private static function companies(array ...$companies): array
    {
        return ['results' => $companies, 'total_results' => count($companies), 'page' => 1, 'per_page' => 10, 'total_pages' => 1];
    }

    /**
     * @param array<string, mixed> ...$establishments
     *
     * @return array<string, mixed>
     */
    private static function company(string $name, array ...$establishments): array
    {
        return ['siren' => substr(Typed::string($establishments[0]['siret']), 0, 9), 'nom_complet' => $name, 'matching_etablissements' => $establishments];
    }

    /**
     * @return array<string, mixed>
     */
    private static function establishment(string $siret, string $address, string $municipalityCode, bool $closed = false): array
    {
        preg_match('/ (\d{5}) (.+)$/', $address, $postalCodeAndCity);

        return ['siret' => $siret, 'adresse' => $address, 'code_postal' => $postalCodeAndCity[1] ?? null, 'libelle_commune' => $postalCodeAndCity[2] ?? null, 'commune' => $municipalityCode, 'activite_principale' => '62.02A', 'etat_administratif' => $closed ? 'F' : 'A'];
    }
}
