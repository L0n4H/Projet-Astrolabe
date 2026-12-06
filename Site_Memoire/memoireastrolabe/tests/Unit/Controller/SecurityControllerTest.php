<?php

namespace App\Tests\Unit\Controller;

use App\Controller\SecurityController;
use PHPUnit\Framework\TestCase;

class SecurityControllerTest extends TestCase
{
    public function testLogoutActionIsInterceptedByTheFirewall(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('This method can be blank - it will be intercepted by the logout key on your firewall.');

        (new SecurityController())->logout();
    }
}
