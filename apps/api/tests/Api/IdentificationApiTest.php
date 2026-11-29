<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * A creation form asks which organizations and persons the account already knows while the member types (ADR 0173).
 * The clues travel in the body, so that no e-mail address reaches a logged URL. Nothing is written.
 */
#[Group('api')]
class IdentificationApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnOrganizationIsIdentifiedByItsWebsite(): void
    {
        $this->login();
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran SA'], 'contactDetails' => ['website' => 'https://safran-group.com']]), 'id');

        $identified = $this->requestJson('POST', '/api/identifications', ['organizations' => [['website' => 'safran-group.com']]]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['persons' => [], 'organizations' => [['status' => 'known', 'candidates' => [['id' => $id, 'name' => 'Safran SA']]]]], $identified);
    }

    public function testAPersonIsIdentifiedByTheirEmail(): void
    {
        $this->login();
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran SA']]), 'id');
        $id = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet'], 'contactDetails' => ['email' => 'n.bonnet@safran.test'], 'organizationIds' => [$safran]]), 'id');

        $identified = $this->requestJson('POST', '/api/identifications', ['persons' => [['emails' => ['n.bonnet@safran.test']]]]);

        $this->assertSame(['persons' => [['status' => 'known', 'candidates' => [['id' => $id, 'name' => 'Nicolas Bonnet']]]], 'organizations' => []], $identified);
    }

    public function testTheNamesakesInTheOrganizationAPersonWorksForComeFirst(): void
    {
        $this->login();
        $atSafran = $this->aContactNamedNicolasBonnetAt('Safran SA');
        $atThales = $this->aContactNamedNicolasBonnetAt('Thales SA');

        $identified = $this->requestJson('POST', '/api/identifications', [
            'organizations' => [['name' => 'Safran SA']],
            'persons' => [['firstName' => 'Nicolas', 'lastName' => 'Bonnet', 'organization' => 0]],
        ]);

        $this->assertSame([$atSafran, $atThales], array_column(self::recordsAt($identified, 'persons', 0, 'candidates'), 'id'));
    }

    public function testMoreThanAHundredOfAKindAreRefused(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/identifications', ['persons' => array_fill(0, 101, ['lastName' => 'Bonnet']), 'organizations' => array_fill(0, 101, ['name' => 'Safran'])]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['persons', 'organizations'], $this->violatedFields($problem));
    }

    private function aContactNamedNicolasBonnetAt(string $organization): string
    {
        $organizationId = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $organization]]), 'id');

        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet'], 'organizationIds' => [$organizationId]]), 'id');
    }
}
