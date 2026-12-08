<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Resource\ProblemResource;
use App\Shared\Resource\ViolationResource;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Refuses a sign-up's code like an invalid field: a problem+json 422, named the way a domain refusal would be
 * (ADR 0073).
 */
#[AsEventListener]
final readonly class SignUpCodeRefusedListener
{
    public function __construct(private NormalizerInterface $normalizer)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $refusal = $event->getThrowable();
        if (!$refusal instanceof SignUpCodeRefused) {
            return;
        }

        $problem = new ProblemResource('Validation Failed', Response::HTTP_UNPROCESSABLE_ENTITY, $refusal->getMessage(), [new ViolationResource('code', $refusal->getMessage(), $refusal->reason)], reason: $refusal->reason);
        $event->setResponse(new JsonResponse($this->normalizer->normalize($problem), $problem->status, ['Content-Type' => 'application/problem+json']));
    }
}
