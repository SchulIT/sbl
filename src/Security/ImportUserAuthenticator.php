<?php

namespace App\Security;

use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class ImportUserAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface {

    public const string HTTP_HEADER = 'X-Token';

    public function __construct(
        #[Autowire(env: 'IMPORT_PSK')] private readonly string $preSharedKey
    ) {

    }

    #[Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response {
        return new JsonResponse([
            'error' => $authException?->getMessage() ?? 'Authentication required.'
        ], Response::HTTP_UNAUTHORIZED);
    }

    #[Override]
    public function supports(Request $request): ?bool {
        return $request->headers->has(static::HTTP_HEADER);
    }

    #[Override]
    public function authenticate(Request $request): Passport {
        $token = $request->headers->get(static::HTTP_HEADER);

        if(empty($this->preSharedKey)) {
            throw new CustomUserMessageAccountStatusException('No token configured.');
        }

        if($token === null) {
            throw new CustomUserMessageAccountStatusException('No token provided.');
        }

        if($token !== $this->preSharedKey) {
            throw new CustomUserMessageAccountStatusException('Invalid token.');
        }

        return new SelfValidatingPassport(new UserBadge('import'));
    }

    #[Override]
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response {
        return null;
    }

    #[Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response {
        return new JsonResponse([
            'error' => $exception->getMessage()
        ], Response::HTTP_UNAUTHORIZED);
    }
}
