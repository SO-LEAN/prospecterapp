<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations;

use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentificationResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\Prospecting\Domain\Model\CorporateNameKey;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * One organization as the client sees it, next to the account's organizations its clues may designate.
 */
final readonly class MatchedClues
{
    /**
     * @param list<CandidateResponse> $designated the organizations the clues' keys designate, each one once, the surest
     *                                            key first
     * @param list<NamedAlike>        $namedAlike when the keys designate none, the organizations whose name begins
     *                                            like the clues' name, newest first
     */
    public function __construct(
        private OrganizationClues $clues,
        private array $designated,
        private array $namedAlike = [],
    ) {
    }

    #[\NoDiscard]
    public function published(): IdentificationResponse
    {
        return match (count($this->designated)) {
            0 => $this->identifiedByName(),
            1 => IdentificationResponse::known($this->designated[0]),
            default => IdentificationResponse::toConfirm($this->designated),
        };
    }

    private function identifiedByName(): IdentificationResponse
    {
        $sameName = $this->sameName();
        usort($sameName, fn (NamedAlike $one, NamedAlike $other): int => $this->isInTheCity($other) <=> $this->isInTheCity($one));

        return [] === $sameName ? IdentificationResponse::new() : IdentificationResponse::toConfirm(array_map(self::candidate(...), $sameName));
    }

    /**
     * @return list<NamedAlike>
     */
    private function sameName(): array
    {
        $nameKey = CorporateNameKey::of($this->clues->name);

        return null === $nameKey ? [] : array_values(array_filter($this->namedAlike, static fn (NamedAlike $organization): bool => CorporateNameKey::of($organization->fullName)?->value === $nameKey->value));
    }

    private function isInTheCity(NamedAlike $organization): bool
    {
        $place = SearchKey::of($this->clues->city);

        return null !== $place && SearchKey::of($organization->city)?->value === $place->value;
    }

    private static function candidate(NamedAlike $organization): CandidateResponse
    {
        return new CandidateResponse($organization->id, $organization->fullName);
    }
}
