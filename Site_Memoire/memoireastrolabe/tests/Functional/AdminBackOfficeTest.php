<?php

namespace App\Tests\Functional;

use App\Controller\Admin\UserCrudController;
use App\Entity\Etat;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminBackOfficeTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private array $createdUserIds = [];
    private string $plainPassword = 'Test-Only-Password-42!';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $requiredTables = array_map(static function ($classMetadata): string {
            return $classMetadata->getTableName();
        }, $metadata);
        $schemaManager = $this->entityManager->getConnection()->createSchemaManager();
        $existingTables = $schemaManager->listTableNames();

        if (array_diff($requiredTables, $existingTables) !== []) {
            $schemaTool = new SchemaTool($this->entityManager);
            if ($existingTables !== []) {
                $schemaTool->dropSchema($metadata);
            }
            $schemaTool->createSchema($metadata);
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdUserIds !== []) {
            $entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
            $tableName = $entityManager->getClassMetadata(User::class)->getTableName();
            $connection = $entityManager->getConnection();

            foreach ($this->createdUserIds as $id) {
                $connection->delete($tableName, ['id' => $id]);
            }
        }

        parent::tearDown();
    }

    /**
     * @testdox TI-01 — La page de connexion répond 200 et affiche le formulaire
     */
    public function testLoginPageIsAvailable(): void
    {
        $crawler = $this->client->request('GET', '/login');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $crawler->filter('form#formConnexion'));
    }

    /**
     * @testdox TI-02 — Une visite anonyme du back-office redirige vers la connexion
     */
    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin');

        self::assertSame(302, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('/login', $this->client->getResponse()->headers->get('Location'));
    }

    /**
     * @testdox TI-03 — Un compte utilisateur sans privilège admin reçoit 403
     */
    public function testNonAdminCannotAccessTheBackOffice(): void
    {
        $user = $this->createUser(['ROLE_USER']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin');

        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testAdministratorCanOpenTheWorkflowPage(): void
    {
        for ($id = 1; $id <= 3; $id++) {
            if ($this->entityManager->find(Etat::class, $id) === null) {
                $this->entityManager->persist((new Etat())->setStatut('État '.$id));
            }
        }
        $this->entityManager->flush();
        $admin = $this->createUser(['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/workflow');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertGreaterThan(0, $crawler->filter('form')->count());
    }

    /**
     * @testdox TNR-01 — Une URL CRUD directe ne contourne pas le rôle ROLE_ADMIN
     */
    public function testDirectCrudUrlDoesNotBypassAdminAuthorization(): void
    {
        $backendUser = $this->createUser(['ROLE_EASYADMIN']);
        $admin = $this->createUser(['ROLE_ADMIN']);
        $this->client->loginUser($backendUser);
        $this->client->request('GET', '/admin');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $url = $this->client->getContainer()->get(AdminUrlGenerator::class)
            ->setController(UserCrudController::class)
            ->setAction('edit')
            ->setEntityId($admin->getId())
            ->generateUrl();

        $this->client->request('GET', $url);

        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    /**
     * @testdox E2E-01 — L’administrateur se connecte, modifie un compte et voit le résultat
     */
    public function testAdminCanLogInUpdateAUserAndSeeThePersistedResult(): void
    {
        $admin = $this->createUser(['ROLE_ADMIN']);
        $loginPage = $this->client->request('GET', '/login');
        $loginForm = $loginPage->selectButton('Connexion')->form([
            'username' => $admin->getUserIdentifier(),
            'password' => $this->plainPassword,
        ]);

        $this->client->submit($loginForm);
        self::assertSame(302, $this->client->getResponse()->getStatusCode());

        $dashboard = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Administration', $dashboard->filter('body')->text());

        $userCrudLink = $dashboard->filter('a[href*="UserCrudController"]')->first();
        self::assertCount(1, $userCrudLink);
        $userList = $this->client->request('GET', $userCrudLink->attr('href'));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $editLink = $userList->filter('a[href*="crudAction=edit"]')->first();
        self::assertCount(1, $editLink);
        $editPage = $this->client->request('GET', $editLink->attr('href'));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $emailInput = $editPage->filter('input[name$="[email]"]');
        self::assertCount(1, $emailInput);
        $emailFieldName = $emailInput->attr('name');
        $formElement = $emailInput->closest('form');
        self::assertNotNull($formElement);
        $form = $formElement->form();
        $form[$emailFieldName] = 'updated-'.$admin->getId().'@example.test';

        $this->client->request(
            'POST',
            $this->client->getRequest()->getUri(),
            array_replace_recursive($form->getPhpValues(), [
                'ea' => [
                    'newForm' => [
                        'btn' => Action::SAVE_AND_RETURN,
                    ],
                ],
            ])
        );
        self::assertSame(302, $this->client->getResponse()->getStatusCode());

        $resultPage = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertGreaterThan(0, $resultPage->filter('.alert-success')->count());
        self::assertStringContainsString('Utilisateur modifié avec succès.', $resultPage->filter('.alert-success')->text());

        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->clear();
        $updatedUser = $this->entityManager->find(User::class, $admin->getId());

        self::assertNotNull($updatedUser);
        self::assertSame('updated-'.$admin->getId().'@example.test', $updatedUser->getEmail());
    }

    private function createUser(array $roles): User
    {
        $suffix = bin2hex(random_bytes(6));
        $user = (new User())
            ->setUsername('test-admin-'.$suffix)
            ->setEmail('test-admin-'.$suffix.'@example.test')
            ->setRoles($roles);

        $hasher = $this->client->getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $this->plainPassword));

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $this->createdUserIds[] = $user->getId();

        return $user;
    }
}
