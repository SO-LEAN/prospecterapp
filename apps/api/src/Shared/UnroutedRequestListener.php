<?php

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Resource\ProblemResource;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingFailure;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Answers a call that matches no API route, by its path or by its method, with a problem+json, whatever the
 * client accepts. Symfony would otherwise render its HTML error page to a client that does not ask for JSON. Only
 * the router's own failures count: an argument that fails its validation is also a 404, with its violations.
 */
#[AsEventListener]
final readonly class UnroutedRequestListener
{
    public function __construct(private NormalizerInterface $normalizer)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $failure = $event->getThrowable();

        if (!($failure instanceof NotFoundHttpException || $failure instanceof MethodNotAllowedHttpException) || !$this->isUnrouted($failure, $event->getRequest())) {
            return;
        }

        $problem = $this->problemOf($failure);
        $event->setResponse(new JsonResponse($this->normalizer->normalize($problem), $problem->status, ['Content-Type' => 'application/problem+json', ...$failure->getHeaders()]));
    }

    private function isUnrouted(\Throwable $failure, Request $request): bool
    {
        return $failure->getPrevious() instanceof RoutingFailure && str_starts_with($request->getPathInfo(), '/api/');
    }

    private function problemOf(NotFoundHttpException|MethodNotAllowedHttpException $failure): ProblemResource
    {
        return $failure instanceof NotFoundHttpException
            ? new ProblemResource('Not Found', Response::HTTP_NOT_FOUND, 'No route answers this path.')
            : new ProblemResource('Method Not Allowed', Response::HTTP_METHOD_NOT_ALLOWED, 'This route does not accept this method.');
    }
}
