<?php

declare(strict_types=1);

namespace App\Booking\Mcp;

use App\Booking\MyBookingPageReader;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Symfony\Component\Clock\ClockInterface;

final readonly class BookingPageWrites
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyBookingPageReader $myBookingPageReader,
        private ToolResults $results,
    ) {
    }

    /**
     * @template TInput of object
     *
     * @param TInput                                               $input
     * @param \Closure(TInput, string, \DateTimeImmutable): object $command
     * @param ?string                                              $timeZone the time zone of the answered page, UTC by default
     *
     * @return array<string, mixed>
     */
    public function write(object $input, \Closure $command, ?string $timeZone = null): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $memberId = $this->access->member()->memberId();
        $this->commandBus->dispatch($command($this->inputs->valid($input), $memberId, $this->clock->now()));

        return $this->answered($memberId, $timeZone);
    }

    /**
     * @param \Closure(string, \DateTimeImmutable): object $command
     * @param ?string                                      $timeZone the time zone of the answered page, UTC by default
     *
     * @return array<string, mixed>
     */
    public function change(\Closure $command, ?string $timeZone = null): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $memberId = $this->access->member()->memberId();
        $this->commandBus->dispatch($command($memberId, $this->clock->now()));

        return $this->answered($memberId, $timeZone);
    }

    /**
     * @return array<string, mixed>
     */
    private function answered(string $memberId, ?string $timeZone): array
    {
        return $this->results->of($this->myBookingPageReader->read($memberId, $timeZone));
    }
}
