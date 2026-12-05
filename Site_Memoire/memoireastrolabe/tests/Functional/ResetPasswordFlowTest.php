<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\DatabaseWebTestCase;

class ResetPasswordFlowTest extends DatabaseWebTestCase
{
    public function testPasswordResetRequestFormIsAvailable(): void
    {
        $crawler = $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('form[name="reset_password_request_form"]')->count());
    }

    public function testUnknownEmailRequestUsesTheSameConfirmationPage(): void
    {
        $this->client->request('GET', '/reset-password');
        $this->client->submitForm('Envoi du Mail', [
            'reset_password_request_form[email]' => 'unknown@example.test',
        ]);

        self::assertResponseRedirects('/reset-password/check-email');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Si un compte correspond à cet Email', $this->client->getResponse()->getContent());
    }

    public function testResetPageWithoutSessionTokenIsNotFound(): void
    {
        $this->client->request('GET', '/reset-password/reset');

        self::assertResponseStatusCodeSame(404);
    }

    public function testInvalidResetTokenRedirectsWithoutChangingPassword(): void
    {
        $user = (new User())
            ->setUsername('reset-user')
            ->setEmail('reset@example.test')
            ->setPassword('original-hash');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->client->request('GET', '/reset-password/reset/invalid-token');
        self::assertResponseRedirects('/reset-password/reset');
        $this->client->followRedirect();
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSame('original-hash', $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'reset@example.test'])->getPassword());
    }
}
