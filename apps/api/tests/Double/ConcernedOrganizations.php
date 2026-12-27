<?php

declare(strict_types=1);

namespace Tests\App\Double;

/**
 * The organizations that written observations concern, as the tests set them: the read model the policy of
 * `prospecting-failing-reactions` reads (FailingReactionsPolicy). Its read fails once a test asks it to.
 */
final class ConcernedOrganizations
{
    /** @var list<string> */
    private array $organizationIds = [];
    private ?\Throwable $failure = null;

    /**
     * @param list<string> $organizationIds
     */
    public function are(array $organizationIds): void
    {
        $this->organizationIds = $organizationIds;
    }

    public function failReadingWith(\Throwable $failure): void
    {
        $this->failure = $failure;
    }

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        return null === $this->failure ? $this->organizationIds : throw $this->failure;
    }
}
