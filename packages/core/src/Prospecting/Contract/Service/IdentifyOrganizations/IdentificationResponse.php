<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations;

final readonly class IdentificationResponse
{
    public const string KNOWN = 'known';
    public const string NEW = 'new';
    public const string TO_CONFIRM = 'toConfirm';

    /**
     * @param list<CandidateResponse> $candidates
     */
    private function __construct(
        public string $status,
        public array $candidates,
    ) {
    }

    public static function known(CandidateResponse $organization): self
    {
        return new self(self::KNOWN, [$organization]);
    }

    public static function new(): self
    {
        return new self(self::NEW, []);
    }

    /**
     * @param list<CandidateResponse> $candidates
     */
    public static function toConfirm(array $candidates): self
    {
        return new self(self::TO_CONFIRM, $candidates);
    }
}
