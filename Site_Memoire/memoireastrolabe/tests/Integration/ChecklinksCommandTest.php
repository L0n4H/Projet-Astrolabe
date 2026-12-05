<?php

namespace App\Tests\Integration;

use App\Command\ChecklinksCommand;
use App\Entity\Etat;
use App\Entity\Ressource;
use App\Tests\Support\DatabaseWebTestCase;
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

        $deadLink = (new Ressource())
            ->setTitre('Lien mort')
            ->setLien('https://dead.example.test')
            ->setEtat($validState);
        $liveLink = (new Ressource())
            ->setTitre('Lien vivant')
            ->setLien('https://live.example.test')
            ->setEtat($validState);
        $this->entityManager->persist($deadLink);
        $this->entityManager->persist($liveLink);
        $this->entityManager->flush();

        $container = $this->client->getContainer();
        $httpClient = new MockHttpClient(static function (string $method, string $url): MockResponse {
            return new MockResponse('', ['http_code' => strpos($url, 'dead') !== false ? 404 : 200]);
        });
        $command = new ChecklinksCommand($container, $httpClient, $container->get('router'));
        $tester = new CommandTester($command);

        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('Les liens morts ont été traités.', $tester->getDisplay());
        self::assertSame('Ressource invalide', $deadLink->getEtat()->getStatut());
        self::assertSame('Validé et affiché', $liveLink->getEtat()->getStatut());
    }
}
