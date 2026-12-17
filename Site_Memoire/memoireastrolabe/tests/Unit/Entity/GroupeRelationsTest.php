<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Etat;
use App\Entity\Etiquette;
use App\Entity\GenreMusical;
use App\Entity\Groupe;
use App\Entity\Label;
use App\Entity\Membre;
use App\Entity\Musicien;
use App\Entity\Nationalite;
use App\Entity\Passage;
use App\Entity\Ressource;
use PHPUnit\Framework\TestCase;

class GroupeRelationsTest extends TestCase
{
    public function testGroupRelationsExposeOnlyPublicRelatedEntitiesAndRemainBidirectional(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $group = (new Groupe())
            ->setNom('Astro Band')
            ->setDateCreation('2001')
            ->setBiographie('Groupe de test')
            ->setLienImage('https://example.test/band.png')
            ->setEtat($visibleState);
        $group->setImage('band.png');

        self::assertSame('Astro Band', (string) $group);
        self::assertSame('2001', $group->getDateCreation());
        self::assertSame('Groupe de test', $group->getBiographie());
        self::assertSame('band.png', $group->getImage());
        self::assertSame('https://example.test/band.png', $group->getLienImage());

        $visibleTag = (new Etiquette())->setMotsCles('indie')->setEtat($visibleState);
        $hiddenTag = (new Etiquette())->setMotsCles('private')->setEtat($hiddenState);
        $group->addEtiquette($visibleTag)->addEtiquette($visibleTag)->addEtiquette($hiddenTag);
        self::assertSame([$visibleTag], $group->getVisibleEtiquettes());
        $group->removeEtiquette($visibleTag);
        self::assertFalse($group->getEtiquettes()->contains($visibleTag));

        $visibleGenre = (new GenreMusical())->setNom('Rock')->setEtat($visibleState);
        $hiddenGenre = (new GenreMusical())->setNom('Secret')->setEtat($hiddenState);
        $group->addGenreMusical($visibleGenre)->addGenreMusical($hiddenGenre);
        self::assertSame([$visibleGenre], $group->getVisibleGenresMusicaux());
        $group->removeGenreMusical($hiddenGenre);

        $firstNationality = (new Nationalite())->setNom('Française')->setEtat($visibleState);
        $secondNationality = (new Nationalite())->setNom('Belge')->setEtat($hiddenState);
        $group->addNationalite($firstNationality)->addNationalite($firstNationality)->addNationalite($secondNationality);
        self::assertSame([$firstNationality], $group->getVisibleNationalites());
        self::assertSame(['Française'], $group->getVisibleNationaliteNames());
        self::assertSame($firstNationality, $group->getNationalite());
        self::assertSame($firstNationality, $group->getVisibleNationalite());
        self::assertTrue($firstNationality->getGroupes()->contains($group));
        $group->removeNationalite($firstNationality);
        self::assertFalse($firstNationality->getGroupes()->contains($group));
        $group->setNationalite($secondNationality)->setNationalite(null);
        self::assertCount(0, $group->getNationalites());

        $label = (new Label())
            ->setNom('Label')
            ->setDateCreation('1999')
            ->setEtat($visibleState);
        $group->addLabel($label);
        $label->addGroupe($group);
        self::assertSame([$label], $group->getVisibleLabels());
        $label->removeGroupe($group);
        $group->removeLabel($label);

        $visibleMusician = (new Musicien())->setNomScene('Musician')->setEtat($visibleState);
        $member = (new Membre())->setMusicien($visibleMusician);
        $group->addMembre($member)->addMembre($member);
        self::assertSame([$member], $group->getVisibleMembres());
        $group->removeMembre($member);
        self::assertNull($member->getGroupe());

        $passage = (new Passage())->setGroupe($group);
        $group->addPassage($passage)->addPassage($passage);
        self::assertSame([$passage], $group->getVisiblePassages());
        $group->removePassage($passage);
        self::assertNull($passage->getGroupe());

        $resource = (new Ressource())->setEtat($visibleState);
        $group->addRessource($resource)->addRessource($resource);
        self::assertSame([$resource], $group->getVisibleRessources());
        $group->removeRessource($resource);
        self::assertFalse($group->getRessources()->contains($resource));

        self::assertSame([], $group->getVisibleMembres());
        self::assertSame([], $group->getVisiblePassages());
    }
}
