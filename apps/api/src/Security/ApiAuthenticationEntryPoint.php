<?php

declare(strict_types=1);

namespace App\Security;

use App\Shared\Resource\ProblemResource;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * API calls without a valid access token get a problem+json 401, like every other API error. A refused token's
 * challenge says it is invalid (RFC 6750), and a removed member's 401 says why (ADR 0075). A person whose sign-up is
 * refused gets a 403 that says so (ADR 0262).
 */
final readonly class ApiAuthenticationEntryPoint implements AuthenticationEntryPointInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(private NormalizerInterface $normalizer)
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): JsonResponse
    {
        return $this->unauthorized('Bearer');
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof SignUpRefused => $this->signUpRefused(),
            $exception instanceof AccessRemoved => $this->unauthorized('Bearer error="invalid_token"', $exception->getMessageKey(), AccessRemoved::REASON),
            default => $this->unauthorized('Bearer error="invalid_token"'),
        };
    }

    private function signUpRefused(): JsonResponse
    {
        $problem = new ProblemResource('Forbidden', Response::HTTP_FORBIDDEN, 'The sign-up is refused.', reason: SignUpRefused::REASON);

        return new JsonResponse($this->normalizer->normalize($problem), $problem->status, ['Content-Type' => 'application/problem+json']);
    }

    private function unauthorized(string $challenge, string $detail = 'A valid access token of the user pool is required.', ?string $reason = null): JsonResponse
    {
        $problem = new ProblemResource('Unauthorized', Response::HTTP_UNAUTHORIZED, $detail, reason: $reason);

        return new JsonResponse($this->normalizer->normalize($problem), $problem->status, [
            'Content-Type' => 'application/problem+json',
            'WWW-Authenticate' => $challenge,
        ]);
    }
}
