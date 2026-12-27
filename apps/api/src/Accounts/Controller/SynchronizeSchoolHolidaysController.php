<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Resource\ProblemContent;
use App\Shared\ServiceUnavailable;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendarUnavailable;
use Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays\SynchronizeSchoolHolidays;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('School holidays')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class SynchronizeSchoolHolidaysController
{
    public function __construct(private CommandBus $commandBus, private ClockInterface $clock)
    {
    }

    #[Route('/api/school-holidays/synchronize', name: 'api_school_holidays_synchronize', methods: ['POST'])]
    #[OA\Post(summary: 'Take the school holidays from the National Education now, for every account')]
    #[OA\Response(response: 204, description: 'The school holidays the National Education publishes replace the previous ones')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 503, description: 'The National Education does not answer (`schoolCalendarUnreachable`). The last school holidays stay', content: new ProblemContent())]
    public function __invoke(): Response
    {
        try {
            $this->commandBus->dispatch(new SynchronizeSchoolHolidays($this->clock->now()));
        } catch (SchoolCalendarUnavailable $unavailable) {
            throw ServiceUnavailable::schoolCalendar($unavailable);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
