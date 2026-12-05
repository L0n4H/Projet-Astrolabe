<?php

namespace App\Tests\Unit\Entity;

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
use App\Entity\User;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

class EntityBehaviorCoverageTest extends TestCase
{
    public function testGenresExposeVisibleAssociationsAndKeepRelationsSynchronized(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($visibleState);
        $visibleGroup = (new Groupe())->setNom('Visible')->setEtat($visibleState);
        $hiddenGroup = (new Groupe())->setNom('Hidden')->setEtat($hiddenState);
        $category = (new CategorieMusicale())->setNom('Musiques actuelles');
        $venue = (new Lieu())->setVille('Paris');
        $event = (new Evenement())
            ->setTitre('Concert')
            ->setDateDebut(new DateTimeImmutable('2026-06-01'))
            ->setDateFin(new DateTimeImmutable('2026-06-01'))
            ->setLieu($venue)
            ->setEtat($visibleState);

        self::assertSame('Jazz', (string) $genre);
        $genre->addGroupe($visibleGroup)->addGroupe($hiddenGroup);
        self::assertSame([$visibleGroup, $hiddenGroup], $genre->getGroupes()->toArray());
        self::assertSame([$visibleGroup], $genre->getVisibleGroupes());
        $genre->removeGroupe($hiddenGroup);

        $genre->addCategorieMusicale($category);
        self::assertTrue($genre->getCategorieMusicales()->contains($category));
        self::assertTrue($category->getGenresMusicaux()->contains($genre));
        $genre->removeCategorieMusicale($category);
        self::assertFalse($category->getGenresMusicaux()->contains($genre));

        $genre->addEvenement($event);
        self::assertSame([$event], $genre->getEvenements()->toArray());
        self::assertSame([$event], $genre->getVisibleEvenements());
        $genre->removeEvenement($event);
        self::assertFalse($event->getGenresMusicaux()->contains($genre));
    }

    public function testInstrumentAndMemberAssociationsAreBidirectional(): void
    {
        $state = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $instrument = (new Instrument())->setNom('Saxophone')->setEtat($state);
        $musician = (new Musicien())->setNomScene('Alex M')->setEtat($state);
        $group = (new Groupe())->setNom('Astro Quartet')->setEtat($state);
        $member = (new Membre())->setMusicien($musician)->setGroupe($group)->setActif(true);

        self::assertSame('Saxophone', (string) $instrument);
        $instrument->addMembre($member);
        self::assertSame([$member], $instrument->getMembres()->toArray());
        self::assertSame([$member], $instrument->getVisibleMembres());
        self::assertTrue($member->getInstruments()->contains($instrument));
        $instrument->removeMembre($member);
        self::assertFalse($member->getInstruments()->contains($instrument));

        $member->addInstrument($instrument);
        $member->removeInstrument($instrument);
        self::assertFalse($member->getInstruments()->contains($instrument));
        self::assertSame('( Astro Quartet ) Alex M', (string) $member);
    }

    public function testLabelAndVenueExposeTheirAssociationsAndLifecycleResets(): void
    {
        $state = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $group = (new Groupe())->setNom('Astro Quartet')->setEtat($state);
        $label = (new Label())
            ->setNom('Astro')
            ->setDateCreation('2000')
            ->setDescription('Indépendant')
            ->setEtat($state)
            ->setLienLogo('https://example.test/logo.png');
        $logo = new File(__FILE__);

        $label->setLogoFile($logo);
        self::assertSame($logo, $label->getLogoFile());
        $label->setLogo('astro.png');
        self::assertSame('astro.png', $label->getLogo());
        self::assertSame('Indépendant', $label->getDescription());
        self::assertSame('https://example.test/logo.png', $label->getLienLogo());
        self::assertSame('Astro (2000)', (string) $label);
        $label->addGroupe($group);
        self::assertSame([$group], $label->getGroupes()->toArray());
        self::assertTrue($group->getLabels()->contains($label));
        $label->removeGroupe($group);

        $venue = (new Lieu())
            ->setVille('Paris')
            ->setCP('75001')
            ->setAdresse('1 rue des Arts')
            ->setNomBatiment('Astrolabe')
            ->setEtat($state);
        $event = (new Evenement())->setEtat($state);
        $venue->addEvenement($event);
        self::assertSame([$event], $venue->getEvenements()->toArray());
        self::assertSame([$event], $venue->getVisibleEvenements());
        $venue->removeEvenement($event);
        self::assertNull($event->getLieu());
        $venue->addEvenement($event);
        $venue->resetEvenements();
        self::assertNull($event->getLieu());
    }

    public function testNationalitiesFilterAndResetGroupAndMusicianRelations(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $nationality = (new Nationalite())
            ->setNom('Française')
            ->setCodeISO('FR')
            ->setEtat($visibleState);
        $visibleGroup = (new Groupe())->setNom('Public')->setEtat($visibleState);
        $hiddenGroup = (new Groupe())->setNom('Private')->setEtat($hiddenState);
        $visibleMusician = (new Musicien())->setNom('Martin')->setEtat($visibleState);
        $hiddenMusician = (new Musicien())->setNom('Secret')->setEtat($hiddenState);
        self::assertSame('Martin Alex', (string) (new Musicien())->setNom('Martin')->setPrenom('Alex'));
        self::assertSame('Alex M', (string) (new Musicien())->setNom('Martin')->setPrenom('Alex')->setNomScene('Alex M'));
        $image = new File(__FILE__);
        $visibleMusician->setImageFile($image);
        self::assertSame($image, $visibleMusician->getImageFile());

        $nationality->addGroupe($visibleGroup)->addGroupe($hiddenGroup);
        self::assertSame([$visibleGroup, $hiddenGroup], $nationality->getGroupes()->toArray());
        self::assertSame([$visibleGroup], $nationality->getVisibleGroupes());
        self::assertSame('Française', (string) $nationality);
        $nationality->removeGroupe($hiddenGroup);
        $nationality->addMusicien($visibleMusician)->addMusicien($hiddenMusician);
        self::assertSame([$visibleMusician, $hiddenMusician], $nationality->getMusiciens()->toArray());
        self::assertSame([$visibleMusician], $nationality->getVisibleMusiciens());
        self::assertSame($nationality, $visibleMusician->getNationalite());
        $nationality->removeMusicien($hiddenMusician);
        self::assertNull($hiddenMusician->getNationalite());

        $nationality->resetMusiciens();
        self::assertNull($visibleMusician->getNationalite());
        $nationality->resetGroupes();
        self::assertFalse($visibleGroup->getNationalites()->contains($nationality));
    }

    public function testEventAndGroupFileAndCollectionMethods(): void
    {
        $state = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $event = (new Evenement())->setTitre('Concert')->setEtat($state);
        $genre = (new GenreMusical())->setNom('Jazz')->setEtat($state);
        $passage = new Passage();
        $file = new File(__FILE__);
        $event->setImageFile($file);
        self::assertSame($file, $event->getImageFile());
        self::assertSame($event, $event->setGenresMusicaux([$genre]));
        $event->addPassage($passage);
        self::assertSame([$passage], $event->getPassages()->toArray());

        $group = (new Groupe())->setNom('Astro Quartet')->setEtat($state);
        $group->setImageFile($file);
        self::assertSame($file, $group->getImageFile());
        $group->addPassage($passage);
        self::assertSame([$passage], $group->getPassages()->toArray());
    }

    public function testTypeRelationsAndResourceFileAccessors(): void
    {
        $state = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $eventType = (new TypeEvenement())->setLabel('Concert')->setEtat($state);
        $event = (new Evenement())->setEtat($state);
        self::assertSame('Concert', (string) $eventType);
        $eventType->addEvenement($event);
        self::assertSame([$event], $eventType->getEvenements()->toArray());
        self::assertSame([$event], $eventType->getVisibleEvenements());
        $eventType->removeEvenement($event);
        self::assertNull($event->getTypeEvenement());
        $eventType->addEvenement($event);
        $eventType->resetEvenements();
        self::assertNull($event->getTypeEvenement());

        $resourceType = (new TypeRessource())->setLabel('Image');
        $resource = (new Ressource())->setEtat($state)->setTitre('Affiche');
        $resource->setFile(new File(__FILE__));
        self::assertSame(__FILE__, $resource->getFile()->getPathname());
        self::assertSame('Image - Affiche', (string) $resource->setType($resourceType));
        $resourceType->addRessource($resource);
        self::assertSame([$resource], $resourceType->getRessources()->toArray());
        self::assertSame([$resource], $resourceType->getVisibleRessources());
        $resourceType->removeRessource($resource);
        self::assertNull($resource->getType());
        $resourceType->addRessource($resource);
        $resourceType->resetRessources();
        self::assertNull($resource->getType());
    }

    public function testResourceAssociationsAndMusicianNationalityAccessors(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $musician = (new Musicien())->setEtat($visibleState);
        $nationality = (new Nationalite())->setNom('Française')->setEtat($visibleState);
        $musician->setNationalite($nationality);
        self::assertSame($nationality, $musician->getNationalite());
        self::assertNull($musician->getVisibleNationalite());

        $member = (new Membre())->setGroupe((new Groupe())->setNom('Astro')->setEtat($visibleState));
        $musician->addMembre($member);
        self::assertSame([$member], $musician->getMembres()->toArray());
        $musician->removeMembre($member);

        $event = (new Evenement())->setEtat($visibleState);
        $resource = (new Ressource())->setEtat($visibleState);
        $group = (new Groupe())->setEtat($visibleState);
        $resource->addEvenement($event);
        self::assertSame([$event], $resource->getEvenements()->toArray());
        self::assertSame([$event], $resource->getVisibleEvenements());
        $resource->removeEvenement($event);
        $resource->addGroupe($group);
        self::assertSame([$group], $resource->getGroupes()->toArray());
        $resource->removeGroupe($group);
    }

    public function testPassageStringAndVisibleEventAndUserTransientCredentials(): void
    {
        $state = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $venue = (new Lieu())->setVille('Paris');
        $event = (new Evenement())
            ->setTitre('Concert')
            ->setLieu($venue)
            ->setEtat($state);
        $group = (new Groupe())->setNom('Astro Quartet')->setEtat($state);
        $passage = (new Passage())
            ->setEvenement($event)
            ->setGroupe($group)
            ->setDateDebut(new DateTimeImmutable('2026-06-01 20:00'))
            ->setDateFin(new DateTimeImmutable('2026-06-01 21:00'));

        self::assertSame($event, $passage->getVisibleEvenement());
        self::assertStringContainsString('Concert à Paris | Astro Quartet', (string) $passage);

        $user = (new User())
            ->setUsername('test-user')
            ->setEmail('test@example.test')
            ->setPassword('hashed')
            ->setPlainPassword('clear-text');
        $user->addRole('ROLE_ADMIN')->addRole('ROLE_ADMIN');
        self::assertSame('clear-text', $user->getPlainPassword());
        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $user->getRoles());
        self::assertTrue($user->isAdmin());
    }
}
