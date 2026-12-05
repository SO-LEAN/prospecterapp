<?php

declare(strict_types=1);

namespace App\Booking\Mcp;

use App\Booking\Input\SlotDurationInput;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Booking\Application\BookingPage\ChooseSlotDuration\ChooseSlotDuration;

/**
 * `PATCH /api/me/booking-page/slot-duration`, for an AI (ADR 0163).
 */
#[Adapts('api_booking_page_choose_slot_duration')]
final readonly class ChooseSlotDurationTool
{
    public function __construct(private BookingPageWrites $writes)
    {
    }

    /**
     * @param int $minutes how long each slot lasts: 15, 30 or 60
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'set-booking-slot-duration', description: 'Set how long each slot of the member\'s booking page lasts: 15, 30 or 60 minutes. Each of their windows must hold at least one slot. Returns the booking page.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(int $minutes): array
    {
        return $this->writes->write(
            new SlotDurationInput($minutes),
            static fn (SlotDurationInput $input, string $memberId, \DateTimeImmutable $now): ChooseSlotDuration => new ChooseSlotDuration(
                memberId: $memberId,
                minutes: $input->minutes ?? throw new \LogicException('A validated duration is given'),
                executedAt: $now,
            ),
        );
    }
}
