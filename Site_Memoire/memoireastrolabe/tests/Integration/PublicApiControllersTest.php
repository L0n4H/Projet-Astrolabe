<?php

namespace App\Tests\Integration;

use App\Entity\CategorieMusicale;
use App\Entity\Etiquette;
use App\Entity\Evenement;
use App\Entity\Etat;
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
use App\Tests\Support\DatabaseWebTestCase;
use DateTimeImmutable;

class PublicApiControllersTest extends DatabaseWebTestCase
{
    public function testHomePageRendersSuccessfully(): void
    {
        $this->client->request('GET', '/');

        self::assertSame(302, $this->client->getResponse()->getStatusCode());
        self::assertSame('/evenements/liste', $this->client->getResponse()->headers->get('Location'));
    }

    public function testPublicApiListEndpointsReturnSuccessfulResponses(): void
    {
        $routes = [
            '/api/categoriesMusicales/liste',
            '/api/etiquettes/liste',
            '/api/evenements/liste',
            '/api/genresMusicaux/liste',
            '/api/groupes/liste',
            '/api/instruments/liste',
            '/api/labels/liste',
            '/api/lieux/liste',
            '/api/membres/liste',
            '/api/musiciens/liste',
            '/api/nationalites/liste',
            '/api/passages/liste',
            '/api/ressources/liste',
            '/api/typesEvenements/liste',
            '/api/typesRessources/liste',
        ];

        foreach ($routes as $route) {
            $this->client->request('GET', $route);
            self::assertSame(200, $this->client->getResponse()->getStatusCode(), $route);
        }
    }

    public function testPublicApiDetailEndpointsRenderPersistedEntities(): void
    {
        $active = (new Etat())->setStatut('Actif');
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($active);
        $category = (new CategorieMusicale())
            ->setNom('Musiques actuelles')
            ->setCategoriePrincipale($genre)
            ->addGenreMusical($genre);
        $tag = (new Etiquette())->setMotsCles('plein-air')->setEtat($active);
        $venue = (new Lieu())
            ->setVille('Paris')
            ->setCP('75001')
            ->setNomBatiment('Salle test')
            ->setEtat($active);
        $eventType = (new TypeEvenement())->setLabel('Festival')->setEtat($active);
        $resourceType = (new TypeRessource())->setLabel('Lien');
        $instrument = (new Instrument())->setNom('Saxophone')->setEtat($active);
        $label = (new Label())
            ->setNom('Label test')
            ->setDateCreation('2000')
            ->setEtat($active);
        $nationality = (new Nationalite())
            ->setNom('Française')
            ->setCodeISO('FR')
            ->setEtat($active);
        $musician = (new Musicien())
            ->setNom('Martin')
            ->setPrenom('Alex')
            ->setNomScene('Alex M')
            ->setNationalite($nationality)
            ->setEtat($active);
        $group = (new Groupe())
            ->setNom('Astro Quartet')
            ->setDateCreation('2010')
            ->setEtat($active);
        $member = (new Membre())
            ->setMusicien($musician)
            ->setGroupe($group)
            ->setActif(true)
            ->addInstrument($instrument);
        $event = (new Evenement())
            ->setTitre('Concert API')
            ->setDateDebut(new DateTimeImmutable('2025-08-14'))
            ->setDateFin(new DateTimeImmutable('2025-08-14'))
            ->setEtat($active)
            ->setLieu($venue)
            ->setTypeEvenement($eventType)
            ->addGenreMusical($genre)
            ->addEtiquette($tag);
        $passage = (new Passage())
            ->setDateDebut(new DateTimeImmutable('2025-08-14 20:00'))
            ->setDateFin(new DateTimeImmutable('2025-08-14 21:00'))
            ->setEvenement($event)
            ->setGroupe($group);
        $resource = (new Ressource())
            ->setLien('https://example.test/astrolabe')
            ->setTitre('Lien du groupe')
            ->setType($resourceType)
            ->setEtat($active)
            ->addEtiquette($tag);

        $group->addNationalite($nationality)
            ->addGenreMusical($genre)
            ->addLabel($label)
            ->addMembre($member)
            ->addPassage($passage)
            ->addRessource($resource);
        $event->addPassage($passage)->addRessource($resource);
        $label->addGroupe($group);

        foreach ([
            $active, $genre, $category, $tag, $venue, $eventType, $resourceType,
            $instrument, $label, $nationality, $musician, $group, $member, $event,
            $passage, $resource,
        ] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        $details = [
            '/api/categoriesMusicales/detail/'.$category->getId(),
            '/api/etiquettes/detail/'.$tag->getId(),
            '/api/evenements/detail/'.$event->getId(),
            '/api/genresMusicaux/detail/'.$genre->getId(),
            '/api/groupes/detail/'.$group->getId(),
            '/api/instruments/detail/'.$instrument->getId(),
            '/api/labels/detail/'.$label->getId(),
            '/api/lieux/detail/'.$venue->getId(),
            '/api/membres/detail/'.$member->getId(),
            '/api/musiciens/detail/'.$musician->getId(),
            '/api/nationalites/detail/'.$nationality->getId(),
            '/api/passages/detail/'.$passage->getId(),
            '/api/ressources/detail/'.$resource->getId(),
            '/api/typesEvenements/detail/'.$eventType->getId(),
            '/api/typesRessources/detail/'.$resourceType->getId(),
        ];

        foreach ($details as $route) {
            $this->client->request('GET', $route);
            self::assertSame(200, $this->client->getResponse()->getStatusCode(), $route);
            self::assertIsArray(json_decode($this->client->getResponse()->getContent(), true), $route);
        }

        $this->client->request('GET', '/api/typesRessources/detail/999999');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame([], json_decode($this->client->getResponse()->getContent(), true));
    }
}
