<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Exception\IncompleteClient;

final readonly class ClientCredentials
{
    /**
     * @throws IncompleteClient
     */
    public function __construct(
        public Provider $provider,
        public string $id,
        #[\SensitiveParameter]
        public string $secret,
    ) {
        if ('' === $id) {
            throw IncompleteClient::withoutItsId();
        }

        if ('' === $secret) {
            throw IncompleteClient::withoutItsSecret();
        }
    }
}
