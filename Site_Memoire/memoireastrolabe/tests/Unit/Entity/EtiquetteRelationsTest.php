<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Etat;
use App\Entity\Etiquette;
use App\Entity\Evenement;
use App\Entity\Groupe;
use App\Entity\Musicien;
use App\Entity\Ressource;
use PHPUnit\Framework\TestCase;

class EtiquetteRelationsTest extends TestCase
{
    public function testTagVisibilityAndBidirectionalAssociations(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $tag = (new Etiquette())->setMotsCles('plein-air')->setEtat($visibleState);
        $visibleGroup = (new Groupe())->setEtat($visibleState);
        $hiddenGroup = (new Groupe())->setEtat($hiddenState);
        $visibleResource = (new Ressource())->setEtat($visibleState);
        $hiddenResource = (new Ressource())->setEtat($hiddenState);
        $visibleMusician = (new Musicien())->setEtat($visibleState);
        $hiddenMusician = (new Musicien())->setEtat($hiddenState);
        $visibleEvent = (new Evenement())->setEtat($visibleState);
        $hiddenEvent = (new Evenement())->setEtat($hiddenState);

        self::assertSame('plein-air', (string) $tag);
        self::assertSame('plein-air', $tag->getMotsCles());
        self::assertSame($visibleState, $tag->getEtat());

        $tag->addGroupe($visibleGroup)->addGroupe($visibleGroup)->addGroupe($hiddenGroup);
        self::assertSame([$visibleGroup, $hiddenGroup], $tag->getGroupes()->toArray());
        self::assertSame([$visibleGroup], $tag->getVisibleGroupes());
        self::assertTrue($visibleGroup->getEtiquettes()->contains($tag));
        $tag->removeGroupe($visibleGroup);
        self::assertFalse($visibleGroup->getEtiquettes()->contains($tag));

        $tag->addRessource($visibleResource)->addRessource($visibleResource)->addRessource($hiddenResource);
        self::assertSame([$visibleResource, $hiddenResource], $tag->getRessources()->toArray());
        self::assertSame([$visibleResource], $tag->getVisibleRessources());
        self::assertTrue($visibleResource->getEtiquettes()->contains($tag));
        $tag->removeRessource($visibleResource);
        self::assertFalse($visibleResource->getEtiquettes()->contains($tag));

        $tag->addMusicien($visibleMusician)->addMusicien($visibleMusician)->addMusicien($hiddenMusician);
        self::assertSame([$visibleMusician, $hiddenMusician], $tag->getMusiciens()->toArray());
        self::assertSame([$visibleMusician], $tag->getVisibleMusiciens());
        self::assertTrue($visibleMusician->getEtiquettes()->contains($tag));
        $tag->removeMusicien($visibleMusician);
        self::assertFalse($visibleMusician->getEtiquettes()->contains($tag));

        $tag->addEvenement($visibleEvent)->addEvenement($visibleEvent)->addEvenement($hiddenEvent);
        self::assertSame([$visibleEvent, $hiddenEvent], $tag->getEvenements()->toArray());
        self::assertSame([$visibleEvent], $tag->getVisibleEvenements());
        self::assertTrue($visibleEvent->getEtiquettes()->contains($tag));
        $tag->removeEvenement($visibleEvent);
        self::assertFalse($visibleEvent->getEtiquettes()->contains($tag));
    }
}
