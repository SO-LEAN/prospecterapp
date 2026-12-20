<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use App\Connectors\Google\GmailPusher;
use App\Shared\Mcp\Adapts;
use App\Shared\Typed;
use Mcp\Server\Capability\Attribute\McpTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The MCP server never lags behind the application (ADR 0163). Every endpoint that a member calls has its tool, which
 * names it by `#[Adapts]`. A member's endpoint is a route whose controller declares `#[IsGranted]` for someone other
 * than Google's Gmail pusher. The endpoints kept on the screen are the exceptions.
 */
class EveryEndpointHasItsToolTest extends KernelTestCase
{
    /**
     * Kept on the screen: the forgetting of a contact (GDPR), the sign-in credentials and the members' second factor,
     * the connection of a connector, its consent given to Google in a browser, and its disconnection, which an AI could
     * not take back without that consent; the client of Google of the account and its notifications of Gmail, its
     * credentials; the identity, address and logo of the account's organization (ADR 0183); the form of an upload, the
     * tool joining a file preparing its own (ADR 0172); the super administrator's sign-up review and school holiday
     * synchronization, and the member whose place they take, which belong to no account an AI acts for (ADR 0262,
     * 0248); and the members of the account, whom an administrator invites.
     */
    private const array NEVER = [
        'api_contacts_forget',
        'api_me_sign_in',
        'api_me_change_login_email',
        'api_me_set_password',
        'api_me_turn_authenticator_app_off',
        'api_me_sign_out_everywhere',
        'api_me_request_email_change',
        'api_me_confirm_email_change',
        'api_me_connections_google_authorize',
        'api_me_connections_google_connect',
        'api_me_connections_google_import_gmail',
        'api_me_connections_google_disconnect',
        'api_me_connections_google_stop_gmail_import',
        'api_me_configure_google_client',
        'api_me_remove_google_client',
        'api_me_configure_gmail_notifications',
        'api_me_remove_gmail_notifications',
        'api_me_require_two_factor',
        'api_me_stop_requiring_two_factor',
        'api_me_revise_organization_identity',
        'api_me_relocate_organization',
        'api_me_change_organization_logo',
        'api_me_remove_organization_logo',
        'api_uploads_prepare',
        'api_sign_ups_list',
        'api_sign_ups_show',
        'api_sign_ups_accept',
        'api_sign_ups_attach',
        'api_sign_ups_refuse',
        'api_sign_ups_freeze',
        'api_sign_ups_awaiting_validation',
        'api_school_holidays_synchronize',
        'api_me_team_register_member',
        'api_me_team_change_member_roles',
        'api_me_team_remove_member',
        'api_me_team_member_removal',
        'api_me_team_reset_second_factor',
        'api_accounts_list',
        'api_members_find',
    ];

    /**
     * Writes that are no DELETE but that nothing takes back, their tools destructive as those of a DELETE: a
     * cancelled exchange is never planned again, a stopped campaign never started again, a dismissed recipient never
     * handled again in their campaign.
     */
    private const array NEVER_TAKEN_BACK = [
        'api_campaigns_dismiss_recipient',
        'api_campaigns_stop',
        'api_exchanges_cancel',
    ];

    /**
     * Readings sent on POST, so that their clues travel in the body and no e-mail address reaches a logged URL.
     */
    private const array READ_BY_POST = [
        'api_identifications_identify',
    ];

    public function testEveryEndpointOfAMemberHasItsTool(): void
    {
        $withoutTool = array_diff(array_keys($this->endpointsOfTheMembers()), array_keys($this->adaptedByATool()), self::NEVER);

        $this->assertSame([], array_values(array_map($this->named(...), $withoutTool)), 'Endpoints without a tool of the MCP server, nor in NEVER');
    }

    public function testEveryToolOfAReadingSaysItChangesNothing(): void
    {
        $routes = self::routes();
        $readings = array_filter($this->adaptedByATool(), static fn (string $tool, string $route): bool => self::reads($routes, $route), ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], array_values(array_filter($readings, static fn (string $tool): bool => true !== self::toolOf($tool)->annotations?->readOnlyHint)), 'Tools of a reading without the annotation readOnlyHint');
    }

    public function testEveryToolOfAWriteSaysWhetherItsAiAsksItsMemberFirst(): void
    {
        $routes = self::routes();
        $writes = array_filter($this->adaptedByATool(), static fn (string $tool, string $route): bool => !self::reads($routes, $route), ARRAY_FILTER_USE_BOTH);
        $removesOrErases = static fn (string $route): bool => ['DELETE'] === $routes->get($route)?->getMethods() || in_array($route, self::NEVER_TAKEN_BACK, true);

        $this->assertSame([], array_keys(array_filter($writes, static fn (string $tool, string $route): bool => [false, $removesOrErases($route)] !== [self::toolOf($tool)->annotations?->readOnlyHint, self::toolOf($tool)->annotations?->destructiveHint], ARRAY_FILTER_USE_BOTH)), 'Tools of a write not saying readOnlyHint false, or destructiveHint true for a DELETE or a write never taken back and false otherwise');
    }

    public function testEveryToolOfAWriteSaysWhetherItReachesOutsideProspecter(): void
    {
        $routes = self::routes();
        $writes = array_filter($this->adaptedByATool(), static fn (string $tool, string $route): bool => !self::reads($routes, $route), ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], array_keys(array_filter($writes, static fn (string $tool): bool => null === self::toolOf($tool)->annotations?->openWorldHint)), 'Tools of a write not saying openWorldHint');
    }

    public function testNoToolAdaptsAnEndpointKeptOnTheScreen(): void
    {
        self::bootKernel();

        $this->assertSame([], array_values(array_intersect(self::NEVER, array_keys($this->adaptedByATool()))), 'Endpoints kept on the screen that a tool adapts');
    }

    public function testEveryEndpointNamedApartExists(): void
    {
        $routes = self::routes();

        $this->assertSame([], array_values(array_filter([...array_keys($this->adaptedByATool()), ...self::NEVER, ...self::NEVER_TAKEN_BACK, ...self::READ_BY_POST], static fn (string $route): bool => null === $routes->get($route))), 'Routes named by #[Adapts], NEVER, NEVER_TAKEN_BACK or READ_BY_POST that no longer exist');
    }

    private static function reads(RouteCollection $routes, string $route): bool
    {
        return ['GET'] === $routes->get($route)?->getMethods() || in_array($route, self::READ_BY_POST, true);
    }

    /**
     * @param class-string $tool
     */
    private static function toolOf(string $tool): McpTool
    {
        return new \ReflectionMethod($tool, '__invoke')->getAttributes(McpTool::class)[0]->newInstance();
    }

    /**
     * @return array<string, Route> by name
     */
    private function endpointsOfTheMembers(): array
    {
        $routes = self::routes()->all();

        return array_filter($routes, static fn (Route $route): bool => self::isGranted(Typed::string($route->getDefault('_controller'))));
    }

    private static function isGranted(string $controller): bool
    {
        if (!str_starts_with($controller, 'App\\')) {
            return false;
        }

        $name = explode('::', $controller)[0];
        $class = class_exists($name) ? new \ReflectionClass($name) : throw new \LogicException(sprintf('No controller class %s', $name));

        $granted = [...$class->getAttributes(IsGranted::class), ...$class->getMethod('__invoke')->getAttributes(IsGranted::class)];

        return [] !== $granted && !array_all($granted, static fn (\ReflectionAttribute $attribute): bool => GmailPusher::ROLE === ($attribute->getArguments()[0] ?? null));
    }

    /**
     * @return array<string, class-string> the tools by the name of the route they adapt
     */
    private function adaptedByATool(): array
    {
        $tools = [];
        foreach ($this->tools() as $tool) {
            foreach ($tool->getAttributes(Adapts::class) as $adapts) {
                $tools[$adapts->newInstance()->route] = $tool->getName();
            }
        }

        return $tools;
    }

    /**
     * @return list<\ReflectionClass<object>>
     */
    private function tools(): array
    {
        $tools = [];
        $source = (self::$kernel ?? self::bootKernel())->getProjectDir().'/src/';
        foreach (glob($source.'*/Mcp/*Tool.php') ?: [] as $file) {
            $name = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($source)));
            $class = class_exists($name) ? new \ReflectionClass($name) : throw new \LogicException(sprintf('No class in %s', $file));
            if ([] !== $class->getMethod('__invoke')->getAttributes(McpTool::class)) {
                $tools[] = $class;
            }
        }

        return $tools;
    }

    private static function routes(): RouteCollection
    {
        return Typed::object(self::getContainer()->get(RouterInterface::class), RouterInterface::class)->getRouteCollection();
    }

    private function named(string $routeName): string
    {
        $route = self::routes()->get($routeName);

        return sprintf('%s %s (%s)', implode('|', $route?->getMethods() ?? []), $route?->getPath(), $routeName);
    }
}
