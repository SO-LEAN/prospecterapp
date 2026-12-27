<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Attachment\AttachFile\AttachFile;
use Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment\AttachmentDownloadResponse;
use Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment\DownloadAttachment;
use Prospecter\Core\Prospecting\Application\Attachment\RemoveAttachment\RemoveAttachment;
use Prospecter\Core\Prospecting\Application\Exchange\LogExchange\LogExchange;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\AttachmentDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ViewExchange;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Tests\Core\Acceptance\Expect;

/**
 * The files attached to "cet échange". The client sends each file to the storage, then attaches the upload to the
 * exchange. The scenarios name a file by its name, and its contents are made from that name.
 */
final class AttachmentContext implements Context
{
    use SharesTheScenario;
    private const int MEGABYTE = 1024 * 1024;
    private const string MEDIA_TYPE = 'application/octet-stream';

    /** @var array<string, string> by name */
    private array $contents = [];
    /** @var array<string, string> the attachment by name */
    private array $attachments = [];
    /** @var array<string, string> the upload, then the file kept, by name */
    private array $files = [];
    private ?AttachmentDownloadResponse $download = null;

    #[When('/^je joins "(?<file>[^"]+)"(?: et "(?<other>[^"]+)")? à cet échange$/')]
    public function iAttach(string $file, string $other = ''): void
    {
        foreach (array_filter([$file, $other]) as $name) {
            $this->attach($name, sprintf('Le contenu de %s', $name));
        }
    }

    #[When('je joins un fichier :file de :megabytes Mo à cet échange')]
    public function iAttachAFileOf(string $file, int $megabytes): void
    {
        $this->attach($file, str_repeat('x', $megabytes * self::MEGABYTE));
    }

    #[Given(':file est joint à cet échange')]
    public function aFileIsAttached(string $file): void
    {
        $this->iAttach($file);
        $this->expectAccepted();
    }

    #[Given(':count fichiers sont joints à cet échange')]
    public function filesAreAttached(int $count): void
    {
        foreach (range(1, $count) as $number) {
            $this->aFileIsAttached(sprintf('fichier-%d.pdf', $number));
        }
    }

    #[When('je joins encore le même envoi à cet échange')]
    public function iAttachTheSameUploadAgain(): void
    {
        $this->application->dispatch(new AttachFile($this->application->signedIn(), $this->scenario->theExchange(), $this->application->newIdentity(), (string) end($this->files), 'encore.pdf', $this->application->now()));
    }

    #[When('je note un e-mail reçu de :contact avec :file joint')]
    public function iNoteAnEmailWith(string $contact, string $file): void
    {
        $this->scenario->rememberTheExchange($this->application->newIdentity());
        $this->application->dispatch(new LogExchange($this->application->signedIn(), $this->scenario->theExchange(), $this->scenario->personIdOf($contact), Channel::Email->value, Direction::Inbound->value, $this->application->now(), null, false, $this->application->now()));
        $this->expectAccepted();
        $this->aFileIsAttached($file);
    }

    #[When('je retire :file')]
    public function iRemove(string $file): void
    {
        $this->application->dispatch(new RemoveAttachment($this->application->signedIn(), $this->scenario->theExchange(), $this->attachments[$file], $this->application->now()));
    }

    #[When('je télécharge :file')]
    public function iDownload(string $file): void
    {
        $this->download = $this->application->downloadAttachment(new DownloadAttachment($this->application->signedIn(), $this->scenario->theExchange(), $this->attachments[$file]));
    }

    #[Then('le détail de l\'échange liste :')]
    public function theDetailLists(TableNode $table): void
    {
        $detail = $this->application->viewExchange(new ViewExchange($this->application->signedIn(), $this->scenario->theExchange(), $this->application->now()));
        $detail = Expect::present($detail, sprintf('The exchange was expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same($table->getColumn(0), array_map(static fn (AttachmentDetail $attachment): string => $attachment->name, $detail->attachments));
    }

    #[Then('le détail de l\'échange cache :count pièces jointes')]
    public function theDetailHidesTheAttachments(int $count): void
    {
        $detail = $this->application->viewExchange(new ViewExchange($this->application->signedIn(), $this->scenario->theExchange(), $this->application->now()));
        $detail = Expect::present($detail, sprintf('The exchange was expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same([[], $count], [$detail->attachments, $detail->hiddenAttachments]);
    }

    #[Then(':file est à rendre conforme')]
    public function theFileIsToRedact(string $file): void
    {
        $detail = $this->application->viewExchange(new ViewExchange($this->application->signedIn(), $this->scenario->theExchange(), $this->application->now()));
        $attachment = array_find($detail->attachments ?? [], static fn (AttachmentDetail $attachment): bool => $attachment->name === $file);
        Expect::that(true === $attachment?->toRedact, sprintf('%s was expected to be redacted', $file));
    }

    #[Then('je télécharge :file tel que je l\'ai joint')]
    public function iDownloadItAsAttached(string $file): void
    {
        $this->iDownload($file);
        $download = Expect::present($this->download, sprintf('A link was expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same($file, $download->name);
        Expect::same($this->contents[$file], $this->application->privateStorage->read($download->url));
    }

    #[Then('le fichier :file est toujours gardé')]
    public function theFileIsStillKept(string $file): void
    {
        Expect::that($this->application->privateStorage->holds($this->files[$file]), sprintf('%s was expected to stay in the storage', $file));
    }

    #[Then('le fichier :file n\'est plus téléchargeable')]
    public function theFileIsNoLongerDownloadable(string $file): void
    {
        $this->iDownload($file);
        Expect::that(null === $this->download, 'No link was expected');
        Expect::that(!$this->application->privateStorage->holds($this->files[$file]), sprintf('%s was expected to be removed from the storage', $file));
    }

    #[Then('la timeline de :contact montre que l\'échange a :count pièces jointes')]
    public function theTimelineCountsTheAttachments(string $contact, int $count): void
    {
        $timeline = $this->application->viewTimeline(new ViewTimeline($this->application->signedIn(), $this->scenario->personIdOf($contact), $this->application->now()));
        Expect::same([$count], array_map(static fn (ExchangeInTimeline $exchange): int => $exchange->attachmentCount, $timeline->exchanges ?? []));
    }

    private function attach(string $name, string $contents): void
    {
        $this->contents[$name] = $contents;
        $this->files[$name] = $this->application->privateStorage->send($contents, self::MEDIA_TYPE);
        $this->attachments[$name] = $this->application->newIdentity();
        $this->application->dispatch(new AttachFile($this->application->signedIn(), $this->scenario->theExchange(), $this->attachments[$name], $this->files[$name], $name, $this->application->now()));
    }

    private function expectAccepted(): void
    {
        Expect::that(null === $this->application->refusal(), sprintf('It was expected to be accepted, got: %s', $this->application->refusal()?->getMessage()));
    }
}
