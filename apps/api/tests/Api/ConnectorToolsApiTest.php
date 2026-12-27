<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\CommandBus;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Connectors\Application\Client\ConfigureMailboxNotifications\ConfigureMailboxNotifications;
use Prospecter\Core\Connectors\Application\Connection\AskForAuthorization\AskForAuthorization;
use Prospecter\Core\Connectors\Application\Connection\Connect\Connect;
use Prospecter\Core\Connectors\Application\MailImport\AskToImportMail\AskToImportMail;
use Tests\App\Base\ActsAsItsEndpoint;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\GoogleDouble;

/**
 * An AI checks the connections of its member with the services outside and catches up the e-mails of their mailbox
 * of Gmail, as its member does on the screens (ADR 0163); connecting or disconnecting stays on the screen.
 */
#[Group('api')]
class ConnectorToolsApiTest extends ApiTestCase
{
    use ActsAsItsEndpoint;

    public function testTheAiChecksTheConnectionsOfItsMember(): void
    {
        $connections = $this->assertTheToolActsAsItsEndpoint('check-my-connections', []);

        $this->assertArrayHasKey('_links', $connections);
    }

    /**
     * The tool checks its controller's role itself (`Security\ToolAccess`), whatever the MCP bundle does with a
     * tool's `#[IsGranted]`. Without that check, the core would refuse the reading with another reason. An
     * administrator's AI reads the client: `ReadingToolsApiTest`.
     */
    public function testTheAiOfAProspectorIsRefusedTheToolReservedToTheAdministrator(): void
    {
        $this->login();

        $refused = $this->answerOf($this->callWithoutHandshake('get-google-client'));

        $this->assertSame([403, 'roleNotAllowed', 'Your role does not allow this action.'], [$refused['status'] ?? null, $refused['reason'] ?? null, $refused['detail'] ?? null]);
    }

    public function testTheAiFindsTheConnectionGoogleRefusesToReconnect(): void
    {
        $this->keepTheKernel();
        $prospector = $this->memberIdOf('prospector-user');
        $commands = self::service(CommandBus::class);
        $at = new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS);
        $commands->dispatch(new AskForAuthorization($prospector, 'google', 'a-state', 'a-verifier', $at));
        $this->google()->grants('a-code', 'michel@exemple.fr', 'a-refresh-token');
        $commands->dispatch(new Connect($prospector, 'a-state', 'a-code', $at));
        $this->google()->refusesTheTokens();
        $this->login();

        $connections = $this->answerOf($this->callWithoutHandshake('check-my-connections', []));

        $this->assertSame([['google', 'toReconnect']], array_map(static fn (array $connection): array => [self::stringAt($connection, 'provider'), self::stringAt($connection, 'state')], self::recordsAt($connections, 'connections')));
    }

    public function testTheAiCatchesUpTheEMailsExchangedWithAContact(): void
    {
        $this->theProspectorImportsTheirMail();
        $ada = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'contactDetails' => ['email' => 'ada@acme.test'], 'organizationIds' => [$this->acme(null)]]), 'id');
        $this->google()->receives('m1', 'Ada Lovelace <ada@acme.test>', 'Votre devis', 'Bonjour Michel.');
        $this->login();

        $this->assertNotTrue($this->callWithoutHandshake('catch-up-contact-emails', ['id' => $ada, 'period' => 'last24Months'])['isError'] ?? false);

        $this->assertSame(["Votre devis\n\nBonjour Michel."], array_column(self::recordsAt($this->requestJson('GET', '/api/contacts/'.$ada.'/exchanges'), 'items'), 'text'));
        $this->assertSame(['{from:ada@acme.test to:ada@acme.test} after:1728982800 -in:draft -in:spam -in:trash'], $this->google()->searches());
    }

    public function testTheAiCatchesUpTheEMailsExchangedWithAnOrganizationItself(): void
    {
        $this->theProspectorImportsTheirMail();
        $acme = $this->acme('contact@acme.test');
        $this->google()->receives('m1', 'ACME <contact@acme.test>', 'Appel d’offres', 'Bonjour Michel.');
        $this->login();

        $this->assertNotTrue($this->callWithoutHandshake('catch-up-organization-emails', ['id' => $acme, 'period' => 'wholeMailbox'])['isError'] ?? false);

        $this->assertSame(["Appel d’offres\n\nBonjour Michel."], array_map(static fn (array $item): string => self::stringAt($item, 'exchange', 'text'), self::recordsAt($this->requestJson('GET', '/api/organizations/'.$acme.'/exchanges'), 'items')));
        $this->assertSame(['{from:contact@acme.test to:contact@acme.test} -in:draft -in:spam -in:trash'], $this->google()->searches());
    }

    /**
     * The prospector connected their Google account importing their mailbox of Gmail, its notifications configured
     * by the administrator, arranged through the use cases.
     */
    private function theProspectorImportsTheirMail(): void
    {
        $this->keepTheKernel();
        $at = new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS);
        $commands = self::service(CommandBus::class);
        $commands->dispatch(new ConfigureMailboxNotifications($this->memberIdOf($this->aMemberOfTheFixtures('admin-user', Role::User, Role::Admin)), 'google', 'projects/solean/topics/gmail', 'push@solean.iam.gserviceaccount.com', $at));
        $prospector = $this->memberIdOf('prospector-user');
        $commands->dispatch(new AskToImportMail($prospector, 'google', 'a-state', 'a-verifier', $at));
        $this->google()->grantsGmail('a-code', 'michel@exemple.fr', 'a-refresh-token');
        $commands->dispatch(new Connect($prospector, 'a-state', 'a-code', $at));
        $this->login();
    }

    /**
     * ACME, a new organization of the account.
     */
    private function acme(?string $email): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => $email]]), 'id');
    }

    private function google(): GoogleDouble
    {
        return self::service(GoogleDouble::class);
    }
}
