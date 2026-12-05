<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MyRecordLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\TemplatedLinkResource;

/**
 * The templates of the records my account lets me read, each under the roles its controller requires (ADR 0251). The
 * client fills the record's id in. A template gives no right: the record's voter still decides.
 */
final readonly class MyRecords
{
    /** Each record's route, with the roles its controller requires. */
    private const array RECORDS = [
        'organization' => ['api_organizations_show', ['ROLE_PROSPECTOR']],
        'contact' => ['api_contacts_show', ['ROLE_PROSPECTOR']],
        'campaign' => ['api_campaigns_show', ['ROLE_PROSPECTOR', User::PERSONAL_DATA]],
    ];

    public function __construct(private Links $routes, private IntentLinks $intentLinks)
    {
    }

    public function links(): MyRecordLinksResource
    {
        return new MyRecordLinksResource(...$this->offered());
    }

    /**
     * @return array<string, TemplatedLinkResource> by link name
     */
    private function offered(): array
    {
        $offered = [];

        foreach (self::RECORDS as $name => [$route, $roles]) {
            if ($this->intentLinks->holdsAll($roles)) {
                $offered[$name] = $this->routes->templated($route);
            }
        }

        return $offered;
    }
}
