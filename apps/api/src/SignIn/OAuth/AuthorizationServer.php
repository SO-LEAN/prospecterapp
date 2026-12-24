<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

/**
 * Its endpoints are named after the API's host, as the protected resource names them (ADR 0157).
 */
final readonly class AuthorizationServer
{
    public function __construct(private ProtectedResource $mcp)
    {
    }

    public function issuer(): string
    {
        return $this->mcp->authorizationServer();
    }

    public function authorizationEndpoint(): string
    {
        return $this->issuer().'/oauth/authorize';
    }

    public function tokenEndpoint(): string
    {
        return $this->issuer().'/oauth/token';
    }

    /**
     * The AIs' Cognito client declares no other address.
     */
    public function callbackEndpoint(): string
    {
        return $this->issuer().'/oauth/callback';
    }
}
