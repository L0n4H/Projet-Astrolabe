<?php

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\AbstractBrowser;

abstract class DatabaseWebTestCase extends WebTestCase
{
    protected AbstractBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $existingTables = $this->entityManager->getConnection()->createSchemaManager()->listTableNames();

        if ($existingTables !== []) {
            $schemaTool->dropSchema($metadata);
        }

        $schemaTool->createSchema($metadata);
    }
}
