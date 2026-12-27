<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment;

use Prospecter\Core\Prospecting\Application\Port\ExchangeAttachmentsRetriever;
use Prospecter\Core\Prospecting\Application\Port\PrivateStorage;
use Prospecter\Core\Prospecting\Domain\Model\AttachmentId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class DownloadAttachmentHandler implements QueryHandler
{
    public function __construct(
        private ExchangeAttachmentsRetriever $exchangeAttachmentsRetriever,
        private Prospectors $prospectors,
        private PrivateStorage $privateStorage,
    ) {
    }

    public function __invoke(DownloadAttachment $query, DownloadAttachmentOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $attachment = $this->exchangeAttachmentsRetriever->of(new ExchangeId($query->exchangeId))->readBy($prospector, new AttachmentId($query->id));

        $output->present(new AttachmentDownloadResponse($attachment->name, $this->privateStorage->downloadLinkOf($attachment->file, $attachment->name)));
    }
}
