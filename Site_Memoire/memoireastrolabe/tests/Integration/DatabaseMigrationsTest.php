<?php

namespace App\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class DatabaseMigrationsTest extends TestCase
{
    public function testNationalityMigrationBackfillsTheJoinTableOnSqlite(): void
    {
        require_once dirname(__DIR__, 2).'/migrations/Version20261022110600.php';
        $connection = $this->createSqliteConnection();
        $connection->executeStatement('CREATE TABLE groupe (id INTEGER PRIMARY KEY, nationalite_id INTEGER DEFAULT NULL)');
        $connection->executeStatement('CREATE TABLE nationalite (id INTEGER PRIMARY KEY)');
        $connection->executeStatement('INSERT INTO nationalite (id) VALUES (10)');
        $connection->executeStatement('INSERT INTO groupe (id, nationalite_id) VALUES (1, 10), (2, NULL)');

        $this->executeMigration(new \DoctrineMigrations\Version20261022110600($connection, new NullLogger()), $connection);

        self::assertSame(
            [['groupe_id' => 1, 'nationalite_id' => 10]],
            $connection->fetchAllAssociative('SELECT groupe_id, nationalite_id FROM groupe_nationalite ORDER BY groupe_id')
        );
    }

    public function testDateTimeMigrationSeparatesExistingDatesAndTimes(): void
    {
        require_once dirname(__DIR__, 2).'/migrations/Version20261020160000.php';
        $connection = $this->createSqliteConnection();
        $connection->executeStatement('CREATE TABLE evenement (id INTEGER PRIMARY KEY, date_debut TEXT NOT NULL, date_fin TEXT NOT NULL)');
        $connection->executeStatement(
            "INSERT INTO evenement (id, date_debut, date_fin) VALUES (1, '2026-03-15 20:45:00', '2026-03-16 01:15:00')"
        );

        $this->executeMigration(new \DoctrineMigrations\Version20261020160000($connection, new NullLogger()), $connection);

        self::assertSame(
            [
                'date_debut' => '2026-03-15',
                'date_fin' => '2026-03-16',
                'heure_debut' => '20:45:00',
                'heure_fin' => '01:15:00',
            ],
            $connection->fetchAssociative('SELECT date_debut, date_fin, heure_debut, heure_fin FROM evenement WHERE id = 1')
        );
    }

    private function createSqliteConnection(): Connection
    {
        return DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
    }

    private function executeMigration(AbstractMigration $migration, Connection $connection): void
    {
        $migration->up(new Schema());

        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }
}
