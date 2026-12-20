<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile;

use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\MemberPresentationResponse;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Rule;

/**
 * The persons who exist among the ids asked, as they would present themselves. Only the members among them present
 * themselves (`Rule\MemberPresentation`).
 */
final readonly class MemberPresentations
{
    /**
     * @param list<MemberPresentation> $persons
     */
    public function __construct(public array $persons)
    {
    }

    /**
     * @return list<MemberPresentationResponse>
     */
    public function presented(): array
    {
        $members = array_filter($this->persons, static fn (MemberPresentation $person): bool => Rule\MemberPresentation::presents(Purpose::from($person->purpose)));

        return array_values(array_map(self::responseOf(...), $members));
    }

    private static function responseOf(MemberPresentation $member): MemberPresentationResponse
    {
        return new MemberPresentationResponse($member->personId, $member->firstName, $member->lastName, $member->picture?->url);
    }
}
