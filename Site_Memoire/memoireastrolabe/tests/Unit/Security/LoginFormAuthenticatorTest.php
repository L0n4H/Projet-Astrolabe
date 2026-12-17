<?php

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Security\LoginFormAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class LoginFormAuthenticatorTest extends TestCase
{
    public function testSuccessfulAuthenticationRedirectsToSavedTargetPath(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects(self::never())->method('generate');
        $authenticator = new LoginFormAuthenticator($urlGenerator);
        $request = $this->createRequest();
        $request->getSession()->set('_security.main.target_path', '/requested-page');
        $token = $this->createMock(TokenInterface::class);
        $token->expects(self::never())->method('getUser');

        $response = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        self::assertSame('/requested-page', $response->getTargetUrl());
    }

    public function testAdminIsRedirectedToBackOffice(): void
    {
        $this->assertUserRedirect(['ROLE_ADMIN'], 'admin', '/admin');
    }

    public function testRegularUserIsRedirectedToEventListing(): void
    {
        $this->assertUserRedirect(['ROLE_USER'], 'listeFront_evenements', '/events');
    }

    private function assertUserRedirect(array $roles, string $route, string $expectedUrl): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects(self::once())
            ->method('generate')
            ->with($route)
            ->willReturn($expectedUrl);
        $authenticator = new LoginFormAuthenticator($urlGenerator);
        $request = $this->createRequest();
        $user = (new User())->setRoles($roles);
        $token = $this->createMock(TokenInterface::class);
        $token->expects(self::once())->method('getUser')->willReturn($user);

        $response = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        self::assertSame($expectedUrl, $response->getTargetUrl());
    }

    private function createRequest(): Request
    {
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }
}
