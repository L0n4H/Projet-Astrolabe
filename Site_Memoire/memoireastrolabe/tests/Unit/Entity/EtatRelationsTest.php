<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Etat;
use App\Entity\Etiquette;
use App\Entity\Evenement;
use App\Entity\GenreMusical;
use App\Entity\Groupe;
use App\Entity\Instrument;
use App\Entity\Label;
use App\Entity\Lieu;
use App\Entity\Musicien;
use App\Entity\Nationalite;
use App\Entity\Ressource;
use App\Entity\TypeEvenement;
use PHPUnit\Framework\TestCase;

class EtatRelationsTest extends TestCase
{
    public function testStateAssociationsStaySynchronizedWhenAddingRemovingAndResetting(): void
    {
        $state = (new Etat())->setStatut('En attente');
        self::assertSame('En attente', (string) $state);

        $associations = [
            ['getRessources', 'addRessource', 'removeRessource', new Ressource()],
            ['getLieux', 'addLieux', 'removeLieux', new Lieu()],
            ['getEvenements', 'addEvenement', 'removeEvenement', new Evenement()],
            ['getTypeEvenements', 'addTypeEvenement', 'removeTypeEvenement', new TypeEvenement()],
            ['getGroupes', 'addGroupe', 'removeGroupe', new Groupe()],
            ['getGenresMusicaux', 'addGenresMusicaux', 'removeGenresMusicaux', new GenreMusical()],
            ['getInstruments', 'addInstrument', 'removeInstrument', new Instrument()],
            ['getMusiciens', 'addMusicien', 'removeMusicien', new Musicien()],
            ['getNationalites', 'addNationalite', 'removeNationalite', new Nationalite()],
            ['getLabels', 'addLabel', 'removeLabel', new Label()],
            ['getEtiquettes', 'addEtiquette', 'removeEtiquette', new Etiquette()],
        ];

        foreach ($associations as [$getter, $adder, $remover, $entity]) {
            $state->$adder($entity);
            $state->$adder($entity);

            self::assertCount(1, $state->$getter());
            self::assertSame($state, $entity->getEtat());

            $state->$remover($entity);
            $state->$remover($entity);

            self::assertCount(0, $state->$getter());
            self::assertNull($entity->getEtat());
        }

        $resource = new Ressource();
        $state->addRessource($resource);
        $state->resetRessources();
        self::assertNull($resource->getEtat());
    }
}
