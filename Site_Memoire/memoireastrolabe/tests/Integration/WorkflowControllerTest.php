<?php

namespace App\Tests\Integration;

use App\Controller\Admin\WorkflowController;
use App\Entity\Etat;
use App\Entity\Etiquette;
use App\Entity\GenreMusical;
use App\Entity\Instrument;
use App\Entity\Label;
use App\Entity\Lieu;
use App\Entity\Musicien;
use App\Entity\Nationalite;
use App\Entity\TypeEvenement;
use App\Entity\TypeRessource;
use App\Twig\CustomExtension;
use App\Repository\EtiquetteRepository;
use App\Repository\GenreMusicalRepository;
use App\Repository\InstrumentRepository;
use App\Repository\LabelRepository;
use App\Repository\LieuRepository;
use App\Repository\MembreRepository;
use App\Repository\MusicienRepository;
use App\Repository\NationaliteRepository;
use App\Repository\RessourceRepository;
use App\Repository\TypeEvenementRepository;
use App\Repository\TypeRessourceRepository;
use App\Repository\GroupeRepository;
use App\Tests\Support\DatabaseWebTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpFoundation\Request;

class WorkflowControllerTest extends DatabaseWebTestCase
{
    public function testWorkflowCreatesReferenceDataAndRejectsDuplicateNationalities(): void
    {
        foreach (['Validé et affiché', 'Validé et caché', 'En attente de validation'] as $label) {
            $this->entityManager->persist((new Etat())->setStatut($label));
        }
        $this->entityManager->flush();

        $container = $this->client->getContainer();
        $controller = new WorkflowController(
            $this->entityManager,
            $container->get(TypeEvenementRepository::class),
            $container->get(LieuRepository::class),
            $container->get(InstrumentRepository::class),
            $container->get(MusicienRepository::class),
            $container->get(MembreRepository::class),
            $container->get(GroupeRepository::class),
            $container->get(EtiquetteRepository::class),
            $container->get(GenreMusicalRepository::class),
            $container->get(LabelRepository::class),
            $container->get(RessourceRepository::class),
            $container->get(TypeRessourceRepository::class),
            $container->get(AdminUrlGenerator::class),
            $container->get(NationaliteRepository::class)
        );
        $uploadDirectory = dirname(__DIR__, 2).'/var/workflow-coverage-uploads';
        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0777, true);
        }
        $uploadContainer = new \Symfony\Component\DependencyInjection\Container();
        $uploadParameters = [];
        foreach (['vichMapEvenement', 'vichMapRessources', 'vichMapGroupe', 'vichMapLabel', 'vichMapMusicien'] as $parameter) {
            $uploadParameters[$parameter] = '/var/workflow-coverage-uploads';
        }
        $uploadContainer->set(
            'parameter_bag',
            new \Symfony\Component\DependencyInjection\ParameterBag\ParameterBag($uploadParameters)
        );
        $controller->setContainer($uploadContainer);
        $testImage = 'data://text/plain;base64,'.base64_encode('test image');

        $this->assertSuccessfulJson($controller->addTag(
            $container->get(EtiquetteRepository::class),
            $this->entityManager,
            $this->jsonRequest(['motCles' => 'indie'])
        ));
        $this->assertSuccessfulJson($controller->addGenreMusic(
            $container->get(GenreMusicalRepository::class),
            $this->entityManager,
            $this->jsonRequest(['nom' => 'rock'])
        ));
        $this->assertSuccessfulJson($controller->addInstr(
            $container->get(InstrumentRepository::class),
            $this->entityManager,
            $this->jsonRequest(['nom' => 'guitare'])
        ));
        $this->assertSuccessfulJson($controller->addLabel(
            $container->get(LabelRepository::class),
            $this->entityManager,
            $this->jsonRequest([
                'nom' => 'Label test',
                'DateDeCrea' => '2020',
                'Desc' => 'Description du label',
                'Img' => ['nom' => 'workflow-label.png', 'file' => $testImage],
            ])
        ));
        $this->assertSuccessfulJson($controller->addLieu(
            $container->get(LieuRepository::class),
            $this->entityManager,
            $this->jsonRequest([
                'nomBat' => 'Salle test',
                'adresse' => '1 rue du test',
                'ville' => 'Paris',
                'cp' => '75001',
            ])
        ));
        $this->assertSuccessfulJson($controller->addNationalite(
            $container->get(NationaliteRepository::class),
            $this->entityManager,
            $this->jsonRequest(['nom' => 'Française', 'codeISO' => 'FR'])
        ));

        $duplicateNationality = $controller->addNationalite(
            $container->get(NationaliteRepository::class),
            $this->entityManager,
            $this->jsonRequest(['nom' => 'Française', 'codeISO' => 'FR'])
        );
        self::assertFalse(json_decode($duplicateNationality->getContent(), true)['success']);
        self::assertSame(1, $this->entityManager->getRepository(\App\Entity\Nationalite::class)->count([]));

        $this->assertSuccessfulJson($controller->addTypeEvent(
            $container->get(TypeEvenementRepository::class),
            $this->entityManager,
            $this->jsonRequest(['label' => 'Concert'])
        ));

        $this->assertSuccessfulJson($controller->addMusicien(
            $container->get(MusicienRepository::class),
            $container->get(EtiquetteRepository::class),
            $this->entityManager,
            $this->jsonRequest([
                'nom' => 'Martin',
                'prenom' => 'Alex',
                'pseudo' => 'Alex M',
                'dateNaiss' => '1990-01-01',
                'photo' => ['nom' => 'workflow-musician.png', 'file' => $testImage],
                'etiquette' => [$this->entityManager->getRepository(Etiquette::class)->findOneBy(['motsCles' => 'indie'])->getId()],
            ])
        ));

        $this->assertSuccessfulJson($controller->addGrp(
            $container->get(InstrumentRepository::class),
            $container->get(MusicienRepository::class),
            $container->get(GroupeRepository::class),
            $container->get(NationaliteRepository::class),
            $container->get(EtiquetteRepository::class),
            $container->get(GenreMusicalRepository::class),
            $container->get(LabelRepository::class),
            $container->get(MembreRepository::class),
            $this->entityManager,
            $this->jsonRequest([
                'nom' => 'Groupe test',
                'date' => '2000',
                'bio' => 'Biographie',
                'photo' => ['nom' => 'workflow-group.png', 'file' => $testImage],
                'nationalites' => [$this->entityManager->getRepository(Nationalite::class)->findOneBy(['nom' => 'Française'])->getId()],
                'etiquettes' => [$this->entityManager->getRepository(Etiquette::class)->findOneBy(['motsCles' => 'indie'])->getId()],
                'genreMusicaux' => [$this->entityManager->getRepository(GenreMusical::class)->findOneBy(['nom' => 'rock'])->getId()],
                'label' => [$this->entityManager->getRepository(Label::class)->findOneBy(['nom' => 'Label test'])->getId()],
                'membres' => [[
                    'id' => $this->entityManager->getRepository(Musicien::class)->findOneBy(['nomScene' => 'Alex M'])->getId(),
                    'Intrument' => [$this->entityManager->getRepository(Instrument::class)->findOneBy(['nom' => 'guitare'])->getId()],
                    'actif' => true,
                ]],
            ])
        ));

        $typeRessource = (new TypeRessource())->setLabel('Image');
        $this->entityManager->persist($typeRessource);
        $this->entityManager->flush();

        $eventPayload = [
            'img' => ['nom' => 'workflow-event.png', 'file' => $testImage],
            'titre' => 'Evenement test',
            'typeEvenement' => $this->entityManager->getRepository(TypeEvenement::class)->findOneBy(['label' => 'Concert'])->getId(),
            'dateDeb' => '2026-03-10',
            'heureDeb' => '20:30',
            'dateFin' => '2026-03-11',
            'heureFin' => '01:00',
            'desc' => 'Description',
            'lieu' => $this->entityManager->getRepository(Lieu::class)->findOneBy(['nomBatiment' => 'Salle test'])->getId(),
            'etiquettes' => [$this->entityManager->getRepository(Etiquette::class)->findOneBy(['motsCles' => 'indie'])->getId()],
            'genreMusicaux' => [$this->entityManager->getRepository(GenreMusical::class)->findOneBy(['nom' => 'rock'])->getId()],
            'ressources' => [[
                'nom' => 'Ressource de test',
                'lien' => 'https://example.test/ressource',
                'img' => ['nom' => 'workflow-resource.png', 'file' => $testImage],
                'type' => $typeRessource->getId(),
                'credits' => 'Crédits',
                'etiquettes' => [$this->entityManager->getRepository(Etiquette::class)->findOneBy(['motsCles' => 'indie'])->getId()],
            ]],
            'passages' => [[
                'dateDeb' => '',
                'dateFin' => '',
                'groupe' => $this->entityManager->getRepository(\App\Entity\Groupe::class)
                    ->findOneBy(['nom' => 'Groupe test'])->getId(),
            ]],
        ];
        $evenementRepository = $container->get(\App\Repository\EvenementRepository::class);
        $this->assertSuccessfulJson($controller->addEvent(
            $container->get(TypeRessourceRepository::class),
            $evenementRepository,
            $container->get(LieuRepository::class),
            $container->get(TypeEvenementRepository::class),
            $container->get(GroupeRepository::class),
            $container->get(EtiquetteRepository::class),
            $container->get(GenreMusicalRepository::class),
            $this->entityManager,
            $this->jsonRequest($eventPayload)
        ));

        $duplicateEvent = $controller->addEvent(
            $container->get(TypeRessourceRepository::class),
            $evenementRepository,
            $container->get(LieuRepository::class),
            $container->get(TypeEvenementRepository::class),
            $container->get(GroupeRepository::class),
            $container->get(EtiquetteRepository::class),
            $container->get(GenreMusicalRepository::class),
            $this->entityManager,
            $this->jsonRequest($eventPayload)
        );
        self::assertFalse(json_decode($duplicateEvent->getContent(), true)['success']);

        $eventPreview = $controller->verifEvent($evenementRepository, $this->jsonRequest($eventPayload));
        self::assertFalse(json_decode($eventPreview->getContent(), true)['success']);

        $eventPreviewPayload = $eventPayload;
        $eventPreviewPayload['titre'] = 'Aperçu événement';
        $eventPreviewPayload['img'] = ['nom' => 'preview.png', 'file' => 'data:image/png;base64,'];
        $eventPreview = $controller->verifEvent($evenementRepository, $this->jsonRequest($eventPreviewPayload));
        $eventPreviewData = json_decode($eventPreview->getContent(), true);
        self::assertTrue($eventPreviewData['success']);
        self::assertSame(['rock'], $eventPreviewData['newItem']['genresMusicaux']);
        self::assertSame(['indie'], $eventPreviewData['newItem']['etiquettes']);
        self::assertSame('preview.png', $eventPreviewData['newItem']['img']['nom']);
        $eventPreviewPayload['img'] = ['lien' => 'https://example.test/preview.png'];
        $eventPreview = $controller->verifEvent($evenementRepository, $this->jsonRequest($eventPreviewPayload));
        self::assertSame('https://example.test/preview.png', json_decode($eventPreview->getContent(), true)['newItem']['img']);

        $groupId = $this->entityManager->getRepository(\App\Entity\Groupe::class)
            ->findOneBy(['nom' => 'Groupe test'])->getId();
        $passagePreview = $controller->verifPassage($this->jsonRequest([[
            'dateDeb' => '2001-01-01',
            'dateFin' => '2000-01-01',
            'groupe' => $groupId,
        ]]));
        $passagePreviewData = json_decode($passagePreview->getContent(), true);
        self::assertFalse($passagePreviewData['success']);
        self::assertSame(
            'La date de début ne peut pas être suppérieure à la date de fin',
            $passagePreviewData['errorText']
        );

        $ressourcePreview = $controller->verifRessource($this->jsonRequest([[
            'nom' => 'Visuel test',
            'img' => ['nom' => 'visuel.png', 'file' => 'data:image/png;base64,'],
            'lien' => '',
            'type' => $typeRessource->getId(),
            'etiquettes' => [$this->entityManager->getRepository(Etiquette::class)->findOneBy(['motsCles' => 'indie'])->getId()],
            'credits' => 'Crédits',
        ]]));
        $ressourcePreviewData = json_decode($ressourcePreview->getContent(), true);
        self::assertTrue($ressourcePreviewData['success']);
        self::assertSame('Visuel test', $ressourcePreviewData['newItem'][0]['titre']);

        $resourceLinkPreview = $controller->verifRessource($this->jsonRequest([[
            'nom' => 'Lien test',
            'img' => [],
            'lien' => 'https://example.test/image.jpg',
            'type' => $typeRessource->getId(),
            'etiquettes' => [],
            'credits' => '',
        ]]));
        self::assertSame(
            'https://example.test/image.jpg',
            json_decode($resourceLinkPreview->getContent(), true)['newItem'][0]['img']
        );

        $duplicateResponses = [
            $controller->addTag($container->get(EtiquetteRepository::class), $this->entityManager, $this->jsonRequest(['motCles' => 'indie'])),
            $controller->addGenreMusic($container->get(GenreMusicalRepository::class), $this->entityManager, $this->jsonRequest(['nom' => 'rock'])),
            $controller->addInstr($container->get(InstrumentRepository::class), $this->entityManager, $this->jsonRequest(['nom' => 'guitare'])),
            $controller->addLabel($container->get(LabelRepository::class), $this->entityManager, $this->jsonRequest([
                'nom' => 'Label test', 'DateDeCrea' => '2020', 'Desc' => 'Description', 'Img' => ['lien' => ''],
            ])),
            $controller->addLieu($container->get(LieuRepository::class), $this->entityManager, $this->jsonRequest([
                'nomBat' => 'Salle test', 'adresse' => '1 rue du test', 'ville' => 'Paris', 'cp' => '75001',
            ])),
            $controller->addMusicien($container->get(MusicienRepository::class), $container->get(EtiquetteRepository::class), $this->entityManager, $this->jsonRequest([
                'nom' => 'Martin', 'prenom' => 'Alex', 'pseudo' => 'Alex M', 'dateNaiss' => '1990-01-01',
                'photo' => ['lien' => ''], 'etiquette' => [],
            ])),
            $controller->addNationalite($container->get(NationaliteRepository::class), $this->entityManager, $this->jsonRequest([
                'nom' => 'Française', 'codeISO' => 'FR',
            ])),
            $controller->addTypeEvent($container->get(TypeEvenementRepository::class), $this->entityManager, $this->jsonRequest(['label' => 'Concert'])),
            $controller->addGrp(
                $container->get(InstrumentRepository::class),
                $container->get(MusicienRepository::class),
                $container->get(GroupeRepository::class),
                $container->get(NationaliteRepository::class),
                $container->get(EtiquetteRepository::class),
                $container->get(GenreMusicalRepository::class),
                $container->get(LabelRepository::class),
                $container->get(MembreRepository::class),
                $this->entityManager,
                $this->jsonRequest([
                    'nom' => 'Groupe test', 'date' => '2000', 'bio' => 'Biographie', 'photo' => ['lien' => ''],
                    'nationalites' => [], 'etiquettes' => [], 'genreMusicaux' => [], 'label' => [], 'membres' => [],
                ])
            ),
        ];
        foreach ($duplicateResponses as $duplicateResponse) {
            self::assertFalse(json_decode($duplicateResponse->getContent(), true)['success']);
        }

        $invalidNationality = $controller->addNationalite(
            $container->get(NationaliteRepository::class),
            $this->entityManager,
            $this->jsonRequest(['nom' => 'Code invalide', 'codeISO' => 'FRA'])
        );
        self::assertFalse(json_decode($invalidNationality->getContent(), true)['success']);

        $uploadedEvent = $this->entityManager->getRepository(\App\Entity\Evenement::class)
            ->findOneBy(['titre' => 'Evenement test']);
        $uploadedGroup = $this->entityManager->getRepository(\App\Entity\Groupe::class)
            ->findOneBy(['nom' => 'Groupe test']);
        $uploadedLabel = $this->entityManager->getRepository(Label::class)
            ->findOneBy(['nom' => 'Label test']);
        $uploadedMusician = $this->entityManager->getRepository(Musicien::class)
            ->findOneBy(['nomScene' => 'Alex M']);
        $uploadedFiles = [
            $uploadedEvent->getImage(),
            $uploadedEvent->getRessources()->first()->getNom(),
            $uploadedGroup->getImage(),
            $uploadedLabel->getLogo(),
            $uploadedMusician->getImage(),
        ];
        foreach ($uploadedFiles as $uploadedFile) {
            $path = $uploadDirectory.'/'.$uploadedFile;
            if (is_file($path)) {
                unlink($path);
            }
        }

        $pendingResource = (new \App\Entity\Ressource())
            ->setTitre('Ressource en attente')
            ->setLien('https://example.test/pending')
            ->setType($typeRessource)
            ->setEtat($this->entityManager->find(Etat::class, 3));
        $this->entityManager->persist($pendingResource);
        $this->entityManager->flush();

        self::assertSame(1, $this->entityManager->getRepository(\App\Entity\Etiquette::class)->count([]));
        self::assertSame(1, $this->entityManager->getRepository(GenreMusical::class)->count([]));
        self::assertSame(1, $this->entityManager->getRepository(Instrument::class)->count([]));
        self::assertSame(1, $this->entityManager->getRepository(Label::class)->count([]));
        self::assertSame(1, $this->entityManager->getRepository(Lieu::class)->count([]));
        self::assertSame(1, $this->entityManager->getRepository(TypeEvenement::class)->count([]));

        $extension = new CustomExtension(
            $this->entityManager,
            $container->get(AdminUrlGenerator::class),
            new MockHttpClient()
        );
        $pendingEntities = $extension->getEntitiesByEtat(3);
        self::assertArrayHasKey('Groupe', $pendingEntities);
        self::assertArrayHasKey('Événement', $pendingEntities);
        self::assertArrayHasKey('Étiquette', $pendingEntities);
        self::assertArrayHasKey('Médias', $pendingEntities);
        self::assertSame(12, (int) $extension->getNbEtatEnAttente());
    }

    private function jsonRequest(array $data): Request
    {
        return Request::create('/', 'POST', [], [], [], [], json_encode($data));
    }

    private function assertSuccessfulJson(\Symfony\Component\HttpFoundation\Response $response): void
    {
        self::assertSame(200, $response->getStatusCode());
        self::assertTrue(json_decode($response->getContent(), true)['success']);
    }
}
