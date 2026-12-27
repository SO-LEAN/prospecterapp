<?php

declare(strict_types=1);

namespace App\Security;

use App\Shared\Resource\ProblemResource;
use App\SignIn\AuthenticatorApps;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * While their account requires a second factor, a member without an authenticator app reaches only their account and
 * their sign-in: the SPA reads them to have the member add the app (ADR 0260). Every other request, their AIs' included,
 * is refused. The super administrator in a member's place is not the member, and passes. It runs once the firewall
 * has signed the member in.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: self::AFTER_THE_FIREWALL)]
final readonly class SecondFactorGate
{
    public const string REASON = 'secondFactorRequired';

    private const int AFTER_THE_FIREWALL = 7;

    /** What the SPA reads to have the member add the app. */
    private const array OPEN_WITHOUT_IT = ['api_me_show', 'api_me_sign_in'];

    public function __construct(
        private TokenStorageInterface $tokens,
        private AuthenticatorApps $authenticatorApps,
        private NormalizerInterface $normalizer,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($this->letsIn($event)) {
            return;
        }

        $problem = new ProblemResource('Forbidden', Response::HTTP_FORBIDDEN, 'Your account requires a second factor: turn your authenticator app on.', reason: self::REASON);
        $event->setResponse(new JsonResponse($this->normalizer->normalize($problem), $problem->status, ['Content-Type' => 'application/problem+json']));
    }

    private function letsIn(RequestEvent $event): bool
    {
        $token = $this->tokens->getToken();
        $user = $token?->getUser();

        return !$event->isMainRequest()
            || !$user instanceof User
            || !$user->isRequiredASecondFactor()
            || $token instanceof SwitchUserToken
            || in_array($event->getRequest()->attributes->get('_route'), self::OPEN_WITHOUT_IT, true)
            || $this->authenticatorApps->isOn($user->memberId());
    }
}
