<?php

declare(strict_types=1);

namespace App\PersonalData\Mcp;

use App\Contacts\ContactComposition;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ImagesOnTheWeb;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use App\Shared\Mcp\WebAddressInput;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\PersonalData\Application\Person\ChangePersonPicture\ChangePersonPicture;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\File\File;

/**
 * `POST /api/contacts/{id}/picture`, for an AI (ADR 0163). The AI gives the image's web address, and Prospecter
 * downloads the image. The screen sends the file instead (ADR 0168).
 */
#[Adapts('api_contacts_change_picture')]
final readonly class ChangeContactPictureTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private ImagesOnTheWeb $images,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private ContactComposition $contactComposition,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $id  the contact's id
     * @param string $url their picture's web address: a JPEG, PNG or WebP image of 2 MB at most. Prospecter downloads it and follows no redirect
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'set-contact-picture', description: 'Give a contact a new picture from the image\'s web address (on their LinkedIn profile, their organization\'s website…). The picture is personal data: it needs the right to manage personal data. Prospecter downloads and keeps the image. Returns the contact.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: true))]
    public function __invoke(string $id, string $url): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $memberId = $this->access->member()->memberId();

        return $this->images->whileDownloaded(
            $this->inputs->valid(new WebAddressInput($url)),
            function (File $picture) use ($id, $memberId): array {
                $this->commandBus->dispatch(new ChangePersonPicture(readerId: $memberId, id: $id, picture: $picture, executedAt: $this->clock->now()));

                return $this->results->of($this->contactComposition->read($memberId, $id));
            },
        );
    }
}
