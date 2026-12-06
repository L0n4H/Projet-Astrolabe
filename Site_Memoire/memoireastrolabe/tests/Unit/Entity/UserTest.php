<?php

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    /**
     * @testdox TU-01 — Un utilisateur neuf conserve son rôle utilisateur
     */
    public function testNewUserHasOnlyTheUserRole(): void
    {
        $user = new User();

        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isAdmin());
    }

    /**
     * @testdox TU-02 — L’identifiant et la représentation correspondent au nom
     */
    public function testUsernameIsTheUserIdentifierAndStringRepresentation(): void
    {
        $user = (new User())->setUsername('admin-test');

        self::assertSame('admin-test', $user->getUserIdentifier());
        self::assertSame('admin-test', (string) $user);
    }

    /**
     * @testdox TU-03 — Les rôles dupliqués sont éliminés et le rôle admin est reconnu
     */
    public function testRolesAreUniqueAndAdminRoleIsRecognized(): void
    {
        $user = (new User())->setRoles(['ROLE_USER', 'ROLE_ADMIN', 'ROLE_ADMIN']);

        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $user->getRoles());
        self::assertTrue($user->isAdmin());
    }
}
