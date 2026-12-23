<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\DynamoUnitOfWork;

final readonly class OutboxDelivery implements Delivery
{
    public function __construct(private CommitOutbox $outbox, private DynamoUnitOfWork $unitOfWork)
    {
    }

    public function deliver(TransportedEvent $event): void
    {
        $this->outbox->add($event);
        $this->unitOfWork->sendTheOutboxOutsideAUnit();
    }
}
