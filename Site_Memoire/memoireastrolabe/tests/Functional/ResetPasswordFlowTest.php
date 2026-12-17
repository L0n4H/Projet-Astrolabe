<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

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

    public function testKnownEmailRequestAndRepeatedRequestAreHandled(): void
    {
        $user = (new User())
            ->setUsername('known-reset-user')
            ->setEmail('known-reset@example.test')
            ->setPassword('original-hash');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->client->request('GET', '/reset-password');
            $this->client->submitForm('Envoi du Mail', [
                'reset_password_request_form[email]' => 'known-reset@example.test',
            ]);
            self::assertResponseRedirects('/reset-password/check-email');
            $this->client->followRedirect();
            self::assertResponseIsSuccessful();
        }
    }

    public function testValidResetTokenAllowsPasswordChange(): void
    {
        $user = (new User())
            ->setUsername('change-reset-user')
            ->setEmail('change-reset@example.test')
            ->setPassword('original-hash');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $resetToken = $this->client->getContainer()
            ->get(ResetPasswordHelperInterface::class)
            ->generateResetToken($user);

        $this->client->request('GET', '/reset-password/reset/'.$resetToken->getToken());
        self::assertResponseRedirects('/reset-password/reset');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Réinitialiser')->form();
        $passwordFields = $crawler->filter('input[type="password"]');
        self::assertSame(2, $passwordFields->count());
        $form[$passwordFields->eq(0)->attr('name')] = 'NewPassword42';
        $form[$passwordFields->eq(1)->attr('name')] = 'NewPassword42';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->entityManager->clear();
        $updatedUser = $this->entityManager->find(User::class, $user->getId());
        self::assertNotSame('original-hash', $updatedUser->getPassword());
        self::assertTrue(
            $this->client->getContainer()->get(UserPasswordHasherInterface::class)
                ->isPasswordValid($updatedUser, 'NewPassword42')
        );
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
