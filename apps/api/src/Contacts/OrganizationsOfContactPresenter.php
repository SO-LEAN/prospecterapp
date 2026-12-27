<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\OrganizationOfContactResource;
use App\Contacts\Resource\OrganizationsOfContactResource;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts\ViewOrganizationsOfContactsOutput;

final class OrganizationsOfContactPresenter implements ViewOrganizationsOfContactsOutput
{
    public private(set) OrganizationsOfContactResource $resource;

    public function __construct(private readonly string $contactId, private readonly Links $links, private readonly ImageResourceFactory $images)
    {
    }

    public function present(array $organizations): void
    {
        $this->resource = new OrganizationsOfContactResource(array_map(fn (OrganizationOfContact $organization): OrganizationOfContactResource => OrganizationOfContactResource::of($organization, $this->links, $this->images), $organizations[$this->contactId] ?? []));
    }
}
