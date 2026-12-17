<?php

namespace App\Tests\Integration;

use App\Entity\Etat;
use App\Entity\CategorieMusicale;
use App\Entity\Etiquette;
use App\Entity\Evenement;
use App\Entity\GenreMusical;
use App\Entity\Groupe;
use App\Entity\Instrument;
use App\Entity\Label;
use App\Entity\Lieu;
use App\Entity\Membre;
use App\Entity\Musicien;
use App\Entity\Nationalite;
use App\Entity\Passage;
use App\Entity\Ressource;
use App\Entity\TypeEvenement;
use App\Entity\TypeRessource;
use App\Form\EvenementType;
use App\Form\RessourceType;
use App\Tests\Support\DatabaseWebTestCase;
use DateTimeImmutable;

class EventFeaturesTest extends DatabaseWebTestCase
{
    public function testNationalitiesAndSeparateEventDatesPersist(): void
    {
        $active = $this->createState('Actif');
        $group = (new Groupe())->setNom('Groupe multiculturel')->setEtat($active);
        $french = (new Nationalite())->setNom('Française')->setCodeISO('FR')->setEtat($active);
        $canadian = (new Nationalite())->setNom('Canadienne')->setCodeISO('CA')->setEtat($active);
        $group->addNationalite($french)->addNationalite($canadian);

        $venue = $this->createVenue($active);
        $event = (new Evenement())
            ->setTitre('Concert des constellations')
            ->setEtat($active)
            ->setLieu($venue)
            ->setDateDebut(new DateTimeImmutable('2025-08-14'))
            ->setDateFin(new DateTimeImmutable('2025-08-16'));

        $this->entityManager->persist($french);
        $this->entityManager->persist($canadian);
        $this->entityManager->persist($group);
        $this->entityManager->persist($event);
        $this->entityManager->flush();
        $groupId = $group->getId();
        $eventId = $event->getId();
        $this->entityManager->clear();

        $storedGroup = $this->entityManager->find(Groupe::class, $groupId);
        $nationalityNames = array_map(
            static function (Nationalite $nationality): string {
                return $nationality->getNom();
            },
            $storedGroup->getNationalites()->toArray()
        );
        sort($nationalityNames);

        $storedEvent = $this->entityManager->find(Evenement::class, $eventId);
        self::assertSame(['Canadienne', 'Française'], $nationalityNames);
        self::assertSame('2025-08-14', $storedEvent->getDateDebut()->format('Y-m-d'));
        self::assertSame('2025-08-16', $storedEvent->getDateFin()->format('Y-m-d'));
        self::assertSame('20:30', $storedEvent->getHeureDebut()->format('H:i'));
        self::assertSame('01:00', $storedEvent->getHeureFin()->format('H:i'));
    }

    public function testEventEndCannotPrecedeItsStart(): void
    {
        $validator = $this->client->getContainer()->get('validator');
        self::assertCount(0, $validator->validate(new Evenement()));

        $event = (new Evenement())
            ->setDateDebut(new DateTimeImmutable('2025-08-14'))
            ->setDateFin(new DateTimeImmutable('2025-08-14'))
            ->setHeureDebut(new DateTimeImmutable('20:30'))
            ->setHeureFin(new DateTimeImmutable('20:00'));

        $violations = $validator->validate($event);
        self::assertCount(1, $violations);
        self::assertSame('heureFin', $violations[0]->getPropertyPath());

        $event->setDateFin(new DateTimeImmutable('2025-08-13'));
        $violations = $validator->validate($event);
        self::assertCount(1, $violations);
        self::assertSame('dateFin', $violations[0]->getPropertyPath());

        $event->setDateFin(new DateTimeImmutable('2025-08-15'))
            ->setHeureFin(new DateTimeImmutable('01:00'));
        self::assertCount(0, $validator->validate($event));

        $event->setDateFin(new DateTimeImmutable('2025-08-14'))
            ->setHeureFin(new DateTimeImmutable('20:30'));
        self::assertCount(0, $validator->validate($event));
    }

    public function testSearchCombinesDateGenreTypeVenueTextAndVisibilityFilters(): void
    {
        $active = $this->createState('Actif');
        $inactive = $this->createState('Brouillon');
        $venue = $this->createVenue($active);
        $otherVenue = $this->createVenue($active, 'Lyon', 'Salle B');
        $type = (new TypeEvenement())->setLabel('Festival')->setEtat($active);
        $otherType = (new TypeEvenement())->setLabel('Concert')->setEtat($active);
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($active);

        $this->entityManager->persist($type);
        $this->entityManager->persist($otherType);
        $this->entityManager->persist($genre);
        $this->entityManager->flush();

        $match = $this->createEvent('Astrolabe Jazz', '2024-05-16', $active, $venue, $type, $genre);
        $wrongQuarter = $this->createEvent('Astrolabe Jazz hiver', '2024-11-16', $active, $venue, $type, $genre);
        $wrongVenue = $this->createEvent('Astrolabe Jazz Lyon', '2024-05-17', $active, $otherVenue, $type, $genre);
        $wrongType = $this->createEvent('Astrolabe Jazz concert', '2024-05-18', $active, $venue, $otherType, $genre);
        $hidden = $this->createEvent('Astrolabe Jazz brouillon', '2024-05-19', $inactive, $venue, $type, $genre);

        foreach ([$match, $wrongQuarter, $wrongVenue, $wrongType, $hidden] as $event) {
            $this->entityManager->persist($event);
        }
        $this->entityManager->flush();

        $results = $this->entityManager->getRepository(Evenement::class)->applySearch([
            'annee' => '2024',
            'trimestre' => '[4,5,6]',
            'genre' => (string) $genre->getId(),
            'type' => (string) $type->getId(),
            'lieu' => (string) $venue->getId(),
            'search' => 'Astrolabe',
        ]);

        self::assertCount(1, $results);
        self::assertSame($match->getId(), $results[0]->getId());
    }

    public function testSearchApiReturnsSeparateDateAndTimeFields(): void
    {
        $active = $this->createState('Actif');
        $venue = $this->createVenue($active);
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($active);
        $event = $this->createEvent('Concert API', '2024-05-16', $active, $venue, null, $genre);
        $event->setHeureDebut(new DateTimeImmutable('19:45'));
        $this->entityManager->persist($genre);
        $this->entityManager->persist($event);
        $this->entityManager->flush();

        $filters = [
            'annee' => '2024',
            'trimestre' => '',
            'genre' => '',
            'type' => '',
            'lieu' => '',
            'search' => '',
        ];
        $this->client->request('GET', '/api/evenements/search?filters='.urlencode(json_encode($filters)));

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('*', $this->client->getResponse()->headers->get('Access-Control-Allow-Origin'));
        $payload = json_decode($this->client->getResponse()->getContent(), true);
        self::assertSame('2024-05-16', $payload[0]['dateDebut']);
        self::assertSame('19:45:00', $payload[0]['heureDebut']);
        self::assertSame(['Jazz'], $payload[0]['genresMusicaux']);
    }

    public function testEventAndResourceFormsExposeSeparateDateTimeAndCollectionFields(): void
    {
        $formFactory = $this->client->getContainer()->get('form.factory');
        $eventForm = $formFactory->createBuilder(EvenementType::class, new Evenement());
        $resourceForm = $formFactory->createBuilder(RessourceType::class, new Ressource());

        foreach (['dateDebut', 'dateFin', 'heureDebut', 'heureFin', 'lieu', 'genresMusicaux'] as $field) {
            self::assertTrue($eventForm->has($field), sprintf('Missing event form field "%s".', $field));
        }

        foreach (['ressources', 'passages'] as $collectionName) {
            $collection = $eventForm->get($collectionName);
            self::assertTrue($collection->getOption('allow_add'));
            self::assertTrue($collection->getOption('allow_delete'));
            self::assertFalse($collection->getOption('by_reference'));
        }

        self::assertTrue($resourceForm->has('lien'));
        self::assertFalse($resourceForm->get('lien')->getOption('required'));
        self::assertTrue($resourceForm->has('file'));
        self::assertTrue($resourceForm->has('type'));
        self::assertTrue($resourceForm->has('etiquettes'));
    }

    public function testListingIncludesContinuousYearsAndRendersAllSevenCards(): void
    {
        $active = $this->createState('Actif');
        $venue = $this->createVenue($active);

        for ($index = 0; $index < 7; $index++) {
            $year = $index % 2 === 0 ? 2020 : 2022;
            $event = $this->createEvent('Événement '.$index, sprintf('%d-06-%02d', $year, $index + 1), $active, $venue);
            $this->entityManager->persist($event);
        }
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/evenements/liste/1');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $crawler->filter('#event_annee option[value="2021"]'));
        self::assertCount(7, $crawler->filter('#container-evenement .program'));
        self::assertCount(7, $crawler->filter('#container-evenement .bg-default'));
    }

    public function testReusableEventCardComponentRendersItsPlaceholderData(): void
    {
        $crawler = $this->client->request('GET', '/evenements/component/card');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('replace_titre', trim($crawler->filter('.program .title')->text()));
        self::assertStringContainsString('replace_image', $this->client->getResponse()->getContent());
    }

    public function testPublicDetailDisplaysFacebookAndInstagramLabelsOnly(): void
    {
        $active = $this->createState('Actif');
        $venue = $this->createVenue($active);
        $event = $this->createEvent('Soirée des réseaux', '2025-08-14', $active, $venue);

        $facebook = (new TypeRessource())->setLabel('Facebook');
        $instagram = (new TypeRessource())->setLabel('Instagram');
        $twitter = (new TypeRessource())->setLabel('Twitter');
        foreach ([$facebook, $instagram, $twitter] as $type) {
            $this->entityManager->persist($type);
        }

        $facebookLink = $this->createResource('https://facebook.example.test/astrolabe', $facebook, $active);
        $instagramLink = $this->createResource('https://instagram.example.test/astrolabe', $instagram, $active);
        $twitterLink = $this->createResource(null, $twitter, $active);
        foreach ([$facebookLink, $instagramLink, $twitterLink] as $resource) {
            $event->addRessource($resource);
        }

        $this->entityManager->persist($event);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/evenements/detail/'.$event->getId());

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            ['Facebook', 'Instagram'],
            $crawler->filter('.logos .social-link-label')->each(static function ($label): string {
                return trim($label->text());
            })
        );
    }

    public function testPublicDetailHandlesMissingAndHiddenEventsAndResourceProposals(): void
    {
        $active = $this->createState('Actif');
        $this->createState('Masqué');
        $pending = $this->createState('En attente');
        $venue = $this->createVenue($active);
        $type = (new TypeRessource())->setLabel('Image');
        $this->entityManager->persist($type);
        $hiddenEvent = $this->createEvent('Événement masqué', '2025-08-14', $this->entityManager->find(Etat::class, 2), $venue);
        $visibleEvent = $this->createEvent('Événement public', '2025-08-15', $active, $venue);
        $this->entityManager->persist($hiddenEvent);
        $this->entityManager->persist($visibleEvent);
        $this->entityManager->flush();

        $this->client->request('GET', '/evenements/detail/99999');
        self::assertResponseStatusCodeSame(301);

        $this->client->request('GET', '/evenements/detail/'.$hiddenEvent->getId());
        self::assertResponseRedirects('/evenements/liste');

        $crawler = $this->client->request('GET', '/evenements/detail/'.$visibleEvent->getId());
        $form = $crawler->filter('form#ressourceForm')->form([
            'ressource[titre]' => 'Proposition publique',
            'ressource[lien]' => 'https://example.test/ressource',
            'ressource[type]' => (string) $type->getId(),
            'ressource[credits]' => 'Crédits',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/evenements/detail/'.$visibleEvent->getId());
        $this->entityManager->clear();
        $resource = $this->entityManager->getRepository(Ressource::class)->findOneBy(['titre' => 'Proposition publique']);
        self::assertNotNull($resource);
        self::assertSame($pending->getId(), $resource->getEtat()->getId());
        self::assertCount(1, $resource->getEvenements());

        $crawler = $this->client->request('GET', '/evenements/detail/'.$visibleEvent->getId());
        $invalidFormValues = $crawler->filter('form#ressourceForm')->form()->getPhpValues();
        $invalidFormValues['ressource']['titre'] = 'Proposition invalide';
        $invalidFormValues['ressource']['type'] = '999';
        $this->client->request('POST', '/evenements/detail/'.$visibleEvent->getId(), $invalidFormValues);

        self::assertResponseRedirects('/evenements/detail/'.$visibleEvent->getId());
        self::assertNull($this->entityManager->getRepository(Ressource::class)->findOneBy(['titre' => 'Proposition invalide']));
    }

    public function testPublicApiDetailSerializesVisibleEventRelationships(): void
    {
        $active = $this->createState('Actif');
        $hidden = $this->createState('Masqué');
        $venue = $this->createVenue($active);
        $type = (new TypeEvenement())->setLabel('Festival')->setEtat($active);
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($active);
        $category = (new CategorieMusicale())->setNom('Musiques actuelles')->addGenreMusical($genre);
        $genre->addCategorieMusicale($category);
        $tag = (new Etiquette())->setMotsCles('plein-air')->setEtat($active);
        $hiddenTag = (new Etiquette())->setMotsCles('interne')->setEtat($hidden);
        $nationality = (new Nationalite())->setNom('Française')->setCodeISO('FR')->setEtat($active);
        $hiddenNationality = (new Nationalite())->setNom('Canadienne')->setCodeISO('CA')->setEtat($hidden);
        $label = (new Label())->setNom('Label API')->setDateCreation('2000')->setEtat($active);
        $instrument = (new Instrument())->setNom('Saxophone')->setEtat($active);
        $musician = (new Musicien())
            ->setNom('Martin')
            ->setPrenom('Alex')
            ->setNomScene('Alex M')
            ->setDateNaissance('1990-01-01')
            ->setEtat($active);
        $member = (new Membre())->setMusicien($musician)->setActif(true)->addInstrument($instrument);
        $group = (new Groupe())
            ->setNom('Astro Quartet')
            ->setDateCreation('2010')
            ->setBiographie('Groupe de jazz')
            ->setEtat($active);
        $group->addNationalite($nationality)->addNationalite($hiddenNationality);
        $group->addEtiquette($tag)->addEtiquette($hiddenTag);
        $group->addGenreMusical($genre);
        $group->addLabel($label);
        $group->addMembre($member);
        $label->addGroupe($group);

        $resourceType = (new TypeRessource())->setLabel('Lien');
        $resource = $this->createResource('https://example.test/media', $resourceType, $active);
        $resource->setCredits('Astrolabe');
        $resource->addEtiquette($tag);
        $group->addRessource($resource);

        $event = $this->createEvent('API Quartet', '2025-08-14', $active, $venue, $type, $genre);
        $event->setDescription('Concert en plein air');
        $event->addEtiquette($tag)->addEtiquette($hiddenTag);
        $event->addRessource($resource);
        $passage = (new Passage())
            ->setDateDebut(new DateTimeImmutable('2025-08-14 20:00'))
            ->setDateFin(new DateTimeImmutable('2025-08-14 21:00'));
        $group->addPassage($passage);
        $event->addPassage($passage);

        foreach ([
            $type, $genre, $category, $tag, $hiddenTag, $nationality, $hiddenNationality,
            $label, $instrument, $musician, $member, $group, $resourceType, $resource, $event,
        ] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        $this->client->request('GET', '/api/evenements/detail/'.$event->getId());

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $payload = json_decode($this->client->getResponse()->getContent(), true);
        self::assertCount(1, $payload, $this->client->getResponse()->getContent());
        $eventPayload = $payload[0];
        self::assertSame('API Quartet', $eventPayload['titre']);
        self::assertSame('Festival', $eventPayload['type']);
        self::assertSame(['Jazz'], array_column($eventPayload['genreMusical'], 'nom'));
        self::assertSame(['Française'], $eventPayload['passages'][0]['groupe']['nationalites']);
        self::assertSame('Alex M', $eventPayload['passages'][0]['groupe']['membres'][0]['musicien']['nomScene']);
    }

    private function createState(string $label): Etat
    {
        $state = (new Etat())->setStatut($label);
        $this->entityManager->persist($state);
        $this->entityManager->flush();

        return $state;
    }

    private function createVenue(Etat $state, string $city = 'Paris', string $building = 'Salle A'): Lieu
    {
        $venue = (new Lieu())
            ->setVille($city)
            ->setCP('75001')
            ->setNomBatiment($building)
            ->setEtat($state);
        $this->entityManager->persist($venue);
        $this->entityManager->flush();

        return $venue;
    }

    private function createEvent(
        string $title,
        string $startDate,
        Etat $state,
        Lieu $venue,
        ?TypeEvenement $type = null,
        ?GenreMusical $genre = null
    ): Evenement {
        $event = (new Evenement())
            ->setTitre($title)
            ->setDateDebut(new DateTimeImmutable($startDate))
            ->setDateFin(new DateTimeImmutable($startDate))
            ->setEtat($state)
            ->setLieu($venue)
            ->setTypeEvenement($type);

        if ($genre !== null) {
            $event->addGenreMusical($genre);
        }

        return $event;
    }

    private function createResource(?string $link, TypeRessource $type, Etat $state): Ressource
    {
        return (new Ressource())
            ->setLien($link)
            ->setTitre($type->getLabel())
            ->setType($type)
            ->setEtat($state);
    }
}
