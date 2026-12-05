<?php

namespace App\Tests\Integration;

use App\Command\ChecklinksCommand;
use App\Entity\Etat;
use App\Entity\Evenement;
use App\Entity\Groupe;
use App\Entity\Label;
use App\Entity\Lieu;
use App\Entity\Musicien;
use App\Entity\Ressource;
use App\Tests\Support\DatabaseWebTestCase;
use DateTimeImmutable;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ChecklinksCommandTest extends DatabaseWebTestCase
{
    public function testCommandMarksOnlyResourcesWithUnavailableLinksAsInvalid(): void
    {
        $states = [];
        foreach ([
            'Validé et affiché',
            'Validé et caché',
            'En attente de validation',
            'Importé et à valider',
            'Ressource invalide',
        ] as $label) {
            $states[] = (new Etat())->setStatut($label);
            $this->entityManager->persist(end($states));
        }
        $this->entityManager->flush();
        $validState = $states[0];
        $errorState = $states[4];

        $deadLink = (new Ressource())
            ->setTitre('Lien mort')
            ->setLien('https://dead.example.test')
            ->setEtat($validState);
        $liveLink = (new Ressource())
            ->setTitre('Lien vivant')
            ->setLien('https://live.example.test')
            ->setEtat($validState);
        $label = (new Label())
            ->setNom('Label mort')
            ->setDateCreation('2000')
            ->setEtat($validState);
        $label->setLogo('dead-label.png');
        $musician = (new Musicien())
            ->setNomScene('Musicien mort')
            ->setEtat($validState);
        $musician->setImage('dead-musician.png');
        $venue = (new Lieu())
            ->setVille('Paris')
            ->setCP('75001')
            ->setNomBatiment('Salle test')
            ->setEtat($validState);
        $event = (new Evenement())
            ->setTitre('Événement mort')
            ->setDateDebut(new DateTimeImmutable('2026-01-01'))
            ->setDateFin(new DateTimeImmutable('2026-01-01'))
            ->setLieu($venue)
            ->setEtat($validState);
        $event->setImage('dead-event.png');
        $group = (new Groupe())
            ->setNom('Groupe mort')
            ->setEtat($validState);
        $group->setImage('dead-group.png');
        $this->entityManager->persist($deadLink);
        $this->entityManager->persist($liveLink);
        foreach ([$label, $musician, $venue, $event, $group] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        $container = $this->client->getContainer();
        $httpClient = new MockHttpClient(static function (string $method, string $url): MockResponse {
            return new MockResponse('', ['http_code' => strpos($url, 'dead') !== false ? 404 : 200]);
        });
        $command = new ChecklinksCommand($container, $httpClient, $container->get('router'));
        $tester = new CommandTester($command);

        self::assertSame(0, $tester->execute(['port' => '8080', '--port' => true]));
        self::assertStringContainsString('Les liens morts ont été traités.', $tester->getDisplay());
        self::assertSame('Ressource invalide', $deadLink->getEtat()->getStatut());
        self::assertSame('Validé et affiché', $liveLink->getEtat()->getStatut());
        foreach ([$label, $musician, $event, $group] as $entity) {
            self::assertSame($errorState, $entity->getEtat());
        }
    }

    public function testCommandMarksLinkRequestExceptionsAsDead(): void
    {
        $errorState = $this->createErrorState();
        $state = (new Etat())->setStatut('Actif');
        $this->entityManager->persist($state);
        $resource = (new Ressource())
            ->setTitre('Lien inaccessible')
            ->setLien('https://throws.example.test')
            ->setEtat($state);
        $this->entityManager->persist($resource);
        $this->entityManager->flush();

        $container = $this->client->getContainer();
        $httpClient = new MockHttpClient(static function (): MockResponse {
            throw new \RuntimeException('Connection failed.');
        });
        $tester = new CommandTester(new ChecklinksCommand($container, $httpClient, $container->get('router')));

        self::assertSame(0, $tester->execute([]));
        self::assertSame($errorState, $resource->getEtat());
    }

    public function testCommandReportsAnImageRequestException(): void
    {
        $this->createErrorState();
        $state = (new Etat())->setStatut('Actif');
        $this->entityManager->persist($state);
        $resource = (new Ressource())
            ->setTitre('Image inaccessible')
            ->setEtat($state);
        $resource->setNom('image.png');
        $this->entityManager->persist($resource);
        $this->entityManager->flush();

        $container = $this->client->getContainer();
        $httpClient = new MockHttpClient(static function (): MockResponse {
            throw new \RuntimeException('Connection failed.');
        });
        $tester = new CommandTester(new ChecklinksCommand($container, $httpClient, $container->get('router')));

        self::assertSame(1, $tester->execute([]));
        self::assertStringContainsString('erreur connexion serveur', $tester->getDisplay());
    }

    private function createErrorState(): Etat
    {
        $states = [];
        for ($index = 1; $index <= 5; $index++) {
            $state = (new Etat())->setStatut($index === 5 ? 'Ressource invalide' : 'État '.$index);
            $this->entityManager->persist($state);
            $states[] = $state;
        }
        $this->entityManager->flush();

        return $states[4];
    }
}
