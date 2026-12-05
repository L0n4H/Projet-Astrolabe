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
use App\Entity\ResetPasswordRequest;
use App\Entity\Ressource;
use App\Entity\TypeEvenement;
use App\Entity\TypeRessource;
use App\Entity\User;
use App\Tests\Support\DatabaseWebTestCase;
use DateTimeImmutable;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

class RepositoryBehaviorTest extends DatabaseWebTestCase
{
    public function testCustomQueriesAndRepositoryMutationsUsePersistedData(): void
    {
        $active = (new Etat())->setStatut('Actif');
        $this->entityManager->persist($active);
        $this->entityManager->flush();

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
        $group = (new Groupe())->setNom('Astro Quartet')->setEtat($active);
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
            ->setTitre('Image du concert')
            ->setType($resourceType)
            ->setEtat($active);
        $group->addNationalite($nationality)
            ->addGenreMusical($genre)
            ->addLabel($label)
            ->addMembre($member)
            ->addPassage($passage)
            ->addRessource($resource);
        $event->addPassage($passage)->addRessource($resource);
        $label->addGroupe($group);

        $user = (new User())
            ->setUsername('coverage-user')
            ->setEmail('coverage@example.test')
            ->setPassword('initial-hash');

        foreach ([
            $genre, $category, $tag, $venue, $eventType, $resourceType, $instrument,
            $label, $nationality, $musician, $group, $member, $event, $passage, $resource, $user,
        ] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        self::assertSame([$tag->getId()], $this->ids(
            $this->entityManager->getRepository(Etiquette::class)->findOneByEtat($tag->getId(), $active->getId())
        ));
        $eventTags = $this->entityManager->getRepository(Evenement::class)->getTagsEvent();
        self::assertSame('plein-air', $eventTags[0]['motsCles']);
        self::assertSame([$genre->getId()], $this->ids(
            $this->entityManager->getRepository(GenreMusical::class)->findOneByEtat($genre->getId(), $active->getId())
        ));
        self::assertSame([$group->getId()], $this->ids(
            $this->entityManager->getRepository(Groupe::class)->findOneByEtat($group->getId(), $active->getId())
        ));
        self::assertSame([$instrument->getId()], $this->ids(
            $this->entityManager->getRepository(Instrument::class)->findOneByEtat($instrument->getId(), $active->getId())
        ));
        self::assertSame([$label->getId()], $this->ids(
            $this->entityManager->getRepository(Label::class)->findOneByEtat($label->getId(), $active->getId())
        ));
        self::assertSame([$venue->getId()], $this->ids(
            $this->entityManager->getRepository(Lieu::class)->findOneByEtat($venue->getId(), $active->getId())
        ));
        self::assertSame([$member->getId()], $this->ids(
            $this->entityManager->getRepository(Membre::class)->findOneByEtat($member->getId(), $active->getId())
        ));
        self::assertSame([$member->getId()], $this->ids(
            $this->entityManager->getRepository(Membre::class)->findMusiciensByGroupeId($group->getId())
        ));
        self::assertSame([$musician->getId()], $this->ids(
            $this->entityManager->getRepository(Musicien::class)->findOneByEtat($musician->getId(), $active->getId())
        ));
        self::assertSame([$nationality->getId()], $this->ids(
            $this->entityManager->getRepository(Nationalite::class)->findOneByEtat($nationality->getId(), $active->getId())
        ));
        self::assertSame([$passage->getId()], $this->ids(
            $this->entityManager->getRepository(Passage::class)->findOneByEtat($passage->getId(), $active->getId())
        ));
        self::assertSame([$resource->getId()], $this->ids(
            $this->entityManager->getRepository(Ressource::class)->findOneByEtat($resource->getId(), $active->getId())
        ));
        self::assertSame([$eventType->getId()], $this->ids(
            $this->entityManager->getRepository(TypeEvenement::class)->findOneByEtat($eventType->getId(), $active->getId())
        ));
        self::assertSame('Astro Quartet', $this->entityManager->getRepository(Groupe::class)->findByNom('astro quartet')->getNom());
        self::assertSame('Salle test', $this->entityManager->getRepository(Lieu::class)->findByNomBatiment('salle test')->getNomBatiment());
        self::assertSame('Festival', $this->entityManager->getRepository(TypeEvenement::class)->findByLabel('festival')->getLabel());
        self::assertNotEmpty($this->entityManager->getRepository(Ressource::class)->getEvenementImage($event->getId()));

        $eventRepository = $this->entityManager->getRepository(Evenement::class);
        $types = $eventRepository->getTypesEvent();
        $venues = $eventRepository->getLieux();
        self::assertSame('Festival', $types[0]['label']);
        self::assertSame('Salle test', $venues[0]['nomBatiment']);

        $resetRepository = $this->entityManager->getRepository(ResetPasswordRequest::class);
        $resetRequest = $resetRepository->createResetPasswordRequest(
            $user,
            new DateTimeImmutable('+1 hour'),
            'selector',
            'hashed-token'
        );
        self::assertNull($resetRequest->getId());
        self::assertSame($user, $resetRequest->getUser());
        $this->assertRepositoryPersistsAndRemoves(ResetPasswordRequest::class, $resetRequest);

        $this->entityManager->getRepository(User::class)->upgradePassword($user, 'upgraded-hash');
        self::assertSame('upgraded-hash', $user->getPassword());
        $unsupportedUser = $this->createMock(PasswordAuthenticatedUserInterface::class);
        try {
            $this->entityManager->getRepository(User::class)->upgradePassword($unsupportedUser, 'unused-hash');
            self::fail('Unsupported password users must not be upgraded.');
        } catch (UnsupportedUserException $exception) {
            self::assertStringContainsString(get_class($unsupportedUser), $exception->getMessage());
        }

        $mutationState = (new Etat())->setStatut('Repository mutation');
        $this->assertRepositoryPersistsAndRemoves(Etat::class, $mutationState);
        $this->assertRepositoryPersistsAndRemoves(CategorieMusicale::class, (new CategorieMusicale())->setNom('Temporary category'));
        $this->assertRepositoryPersistsAndRemoves(Etiquette::class, (new Etiquette())->setMotsCles('Temporary tag')->setEtat($active));
        $this->assertRepositoryPersistsAndRemoves(
            Evenement::class,
            (new Evenement())
                ->setTitre('Temporary event')
                ->setDateDebut(new DateTimeImmutable('2025-01-01'))
                ->setDateFin(new DateTimeImmutable('2025-01-01'))
                ->setEtat($active)
                ->setLieu($venue)
        );
        $this->assertRepositoryPersistsAndRemoves(GenreMusical::class, (new GenreMusical())->setNom('Temporary genre')->setEtat($active));
        $this->assertRepositoryPersistsAndRemoves(Groupe::class, (new Groupe())->setNom('Temporary group')->setEtat($active));
        $this->assertRepositoryPersistsAndRemoves(Instrument::class, (new Instrument())->setNom('Temporary instrument')->setEtat($active));
        $this->assertRepositoryPersistsAndRemoves(
            Label::class,
            (new Label())->setNom('Temporary label')->setDateCreation('2000')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(
            Lieu::class,
            (new Lieu())->setVille('Temporary')->setCP('00000')->setNomBatiment('Temporary venue')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(
            Membre::class,
            (new Membre())->setMusicien($musician)->setGroupe($group)->setActif(true)
        );
        $this->assertRepositoryPersistsAndRemoves(
            Musicien::class,
            (new Musicien())->setNomScene('Temporary musician')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(
            Nationalite::class,
            (new Nationalite())->setNom('Temporary nationality')->setCodeISO('ZZ')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(Passage::class, new Passage());
        $this->assertRepositoryPersistsAndRemoves(
            Ressource::class,
            (new Ressource())->setTitre('Temporary resource')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(
            TypeEvenement::class,
            (new TypeEvenement())->setLabel('Temporary event type')->setEtat($active)
        );
        $this->assertRepositoryPersistsAndRemoves(TypeRessource::class, (new TypeRessource())->setLabel('Temporary resource type'));
        $this->assertRepositoryPersistsAndRemoves(
            User::class,
            (new User())
                ->setUsername('temporary-user')
                ->setEmail('temporary@example.test')
                ->setPassword('temporary-hash')
        );
    }

    private function assertRepositoryPersistsAndRemoves(string $entityClass, object $entity): void
    {
        $repository = $this->entityManager->getRepository($entityClass);
        $repository->add($entity);

        $id = $entity->getId();
        self::assertNotNull($id);
        self::assertInstanceOf($entityClass, $repository->find($id));

        $repository->remove($entity);
        self::assertNull($repository->find($id));
    }

    private function ids(array $entities): array
    {
        return array_map(static function ($entity): ?int {
            return $entity->getId();
        }, $entities);
    }
}
