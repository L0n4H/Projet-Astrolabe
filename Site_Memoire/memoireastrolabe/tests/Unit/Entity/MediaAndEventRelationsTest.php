<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Etat;
use App\Entity\Etiquette;
use App\Entity\Evenement;
use App\Entity\GenreMusical;
use App\Entity\Groupe;
use App\Entity\Lieu;
use App\Entity\Membre;
use App\Entity\Musicien;
use App\Entity\Passage;
use App\Entity\Ressource;
use App\Entity\TypeEvenement;
use App\Entity\TypeRessource;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class MediaAndEventRelationsTest extends TestCase
{
    public function testVisibilityAndBidirectionalMediaRelationsForEventsAndMusicians(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $visibleGroup = (new Groupe())->setNom('Public')->setEtat($visibleState);
        $hiddenGroup = (new Groupe())->setNom('Brouillon')->setEtat($hiddenState);
        $visibleTag = (new Etiquette())->setMotsCles('public')->setEtat($visibleState);
        $hiddenTag = (new Etiquette())->setMotsCles('private')->setEtat($hiddenState);

        $type = (new TypeRessource())->setLabel('Image');
        $resource = (new Ressource())
            ->setLien('https://example.test/media')
            ->setType($type)
            ->setTitre('Visuel')
            ->setCredits('Astrolabe')
            ->setEtat($visibleState);
        $resource->setNom('visuel.png');
        $resource->addEtiquette($visibleTag)->addEtiquette($visibleTag)->addEtiquette($hiddenTag);
        $resource->addGroupe($visibleGroup)->addGroupe($hiddenGroup);

        $venue = (new Lieu())
            ->setVille('Orléans')
            ->setCP('45000')
            ->setNomBatiment('Astrolabe')
            ->setEtat($visibleState);
        $visibleEventType = (new TypeEvenement())->setLabel('Concert')->setEtat($visibleState);
        $hiddenEventType = (new TypeEvenement())->setLabel('Privé')->setEtat($hiddenState);
        $genre = (new GenreMusical())->setNom('Rock')->setEtat($visibleState);
        $hiddenGenre = (new GenreMusical())->setNom('Secret')->setEtat($hiddenState);
        $event = (new Evenement())
            ->setId(42)
            ->setTitre('Concert public')
            ->setDescription('Description')
            ->setEtat($visibleState)
            ->setLieu($venue)
            ->setTypeEvenement($visibleEventType)
            ->setDateDebut(new DateTimeImmutable('2026-06-01'))
            ->setDateFin(new DateTimeImmutable('2026-06-02'))
            ->setHeureDebut(new DateTimeImmutable('19:30'))
            ->setHeureFin(new DateTimeImmutable('23:00'))
            ->setLienImage('https://example.test/event.png');
        $event->setImage('event.png');
        $event->addEtiquette($visibleTag)->addEtiquette($hiddenTag);
        $event->addRessource($resource);
        $event->addGenreMusical($genre)->addGenreMusical($hiddenGenre);

        $passage = (new Passage())
            ->setDateDebut(new DateTimeImmutable('2026-06-01 20:00'))
            ->setDateFin(new DateTimeImmutable('2026-06-01 21:00'))
            ->setGroupe($visibleGroup);
        $event->addPassage($passage)->addPassage($passage);

        self::assertSame('Concert public à Orléans', (string) $event);
        self::assertSame(42, $event->getId());
        self::assertSame('Description', $event->getDescription());
        self::assertSame('event.png', $event->getImage());
        self::assertSame('https://example.test/event.png', $event->getLienImage());
        self::assertSame($visibleEventType, $event->getVisibleTypeEvenements());
        self::assertSame($venue, $event->getVisibleLieu());
        self::assertSame([$visibleTag], $event->getVisibleEtiquettes());
        self::assertSame([$resource], $event->getVisibleRessources());
        self::assertSame([$genre], $event->getVisibleGenresMusicaux());
        self::assertSame([$passage], $event->getVisiblePassages());
        self::assertSame('19:30', $event->getHeureDebut()->format('H:i'));
        self::assertSame('23:00', $event->getHeureFin()->format('H:i'));
        $event->setTypeEvenement($hiddenEventType);
        self::assertNull($event->getVisibleTypeEvenements());
        $event->removeEtiquette($visibleTag);
        $event->removeRessource($resource);
        $event->removeGenreMusical($hiddenGenre);
        $event->removePassage($passage);
        self::assertNull($passage->getEvenement());

        self::assertSame('Image - Visuel', (string) $resource);
        self::assertSame('https://example.test/media', $resource->getLien());
        self::assertSame('visuel.png', $resource->getNom());
        self::assertSame('Image', $resource->getType()->getLabel());
        self::assertSame('Astrolabe', $resource->getCredits());
        self::assertSame([$visibleGroup], $resource->getVisibleGroupes());
        self::assertSame([$visibleTag], $resource->getVisibleEtiquettes());
        $resource->removeEtiquette($visibleTag);
        $resource->removeGroupe($visibleGroup);
        self::assertFalse($visibleGroup->getRessources()->contains($resource));

        $musician = (new Musicien())
            ->setNom('Martin')
            ->setPrenom('Alex')
            ->setNomScene('Alex M')
            ->setDateNaissance('1990-01-01')
            ->setEtat($visibleState)
            ->setLienImage('https://example.test/musician.png');
        $musician->setImage('musician.png');
        $musician->addEtiquette($visibleTag)->addEtiquette($hiddenTag);
        $member = (new Membre())->setGroupe($visibleGroup)->setActif(true);
        $musician->addMembre($member)->addMembre($member);

        self::assertSame('Alex M', (string) $musician);
        self::assertSame('Martin', $musician->getNom());
        self::assertSame('Alex', $musician->getPrenom());
        self::assertSame('1990-01-01', $musician->getDateNaissance());
        self::assertSame('musician.png', $musician->getImage());
        self::assertSame('https://example.test/musician.png', $musician->getLienImage());
        self::assertSame([$visibleTag], $musician->getVisibleEtiquettes());
        self::assertSame([$member], $musician->getVisibleMembres());
        self::assertTrue($member->getActif());
        $musician->removeEtiquette($visibleTag);
        $musician->removeMembre($member);
        self::assertNull($member->getMusicien());
    }
}
