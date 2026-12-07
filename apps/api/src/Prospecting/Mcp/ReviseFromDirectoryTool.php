<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Prospecting\Input\DirectoryRevisionInput;
use App\Shared\Input\AddressInput;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Prospecting\Application\Organization\ReviseFromDirectory\ReviseFromDirectory;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;

/**
 * `POST /api/organizations/{id}/directory-revision`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_revise_from_directory')]
final readonly class ReviseFromDirectoryTool
{
    public function __construct(private OrganizationWrites $writes)
    {
    }

    /**
     * @param string  $id            the id of the organization
     * @param ?string $corporateName the directory's corporate name, when you take it
     * @param ?string $form          the directory's legal form, when you take it
     * @param ?string $siret         the directory's SIRET, when you take it
     * @param ?string $street        the directory's street, when you take its address
     * @param ?string $postalCode    the directory's postal code, when you take its address
     * @param ?string $city          the directory's city, when you take its address
     * @param ?string $country       the directory's country code, when you take its address
     * @param ?int    $revision      the organization's `revision` as you read it. If it has changed since, the change is refused (changedMeanwhile): read the organization again
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'update-organization-from-directory', description: 'Take the fields you chose from the public company directory, with the values get-directory-comparison gave. A field left out is kept. An address replaces the whole address, and Prospecter locates it again. Returns the organization.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $id, ?string $corporateName = null, ?string $form = null, ?string $siret = null, ?string $street = null, ?string $postalCode = null, ?string $city = null, ?string $country = null, ?int $revision = null): array
    {
        return $this->writes->writeOnRevision(
            $id,
            $revision,
            new DirectoryRevisionInput($corporateName, $form, $siret, new AddressInput($street, $postalCode, $city, $country)),
            static fn (DirectoryRevisionInput $input, OrganizationSheet $organization, string $memberId, \DateTimeImmutable $now): ReviseFromDirectory => new ReviseFromDirectory(
                prospectorId: $memberId,
                id: $organization->id,
                executedAt: $now,
                corporateName: $input->corporateName,
                form: $input->form,
                siret: $input->siret,
                street: $input->address?->street,
                postalCode: $input->address?->postalCode,
                city: $input->address?->city,
                country: $input->address?->country,
            ),
        );
    }
}
