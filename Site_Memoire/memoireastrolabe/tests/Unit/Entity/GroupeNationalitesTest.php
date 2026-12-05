<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Groupe;
use App\Entity\Nationalite;
use PHPUnit\Framework\TestCase;

class GroupeNationalitesTest extends TestCase
{
    public function testGroupCanKeepMultipleNationalitiesAndRemoveThemBidirectionally(): void
    {
        $group = (new Groupe())->setNom('Astrolabe');
        $french = (new Nationalite())->setNom('Française')->setCodeISO('FR');
        $canadian = (new Nationalite())->setNom('Canadienne')->setCodeISO('CA');

        $group->addNationalite($french)->addNationalite($canadian)->addNationalite($french);

        self::assertSame([$french, $canadian], $group->getNationalites()->toArray());
        self::assertSame([$group], $french->getGroupes()->toArray());
        self::assertSame([$group], $canadian->getGroupes()->toArray());

        $group->removeNationalite($french);

        self::assertSame([$canadian], array_values($group->getNationalites()->toArray()));
        self::assertCount(0, $french->getGroupes());
        self::assertSame([$group], $canadian->getGroupes()->toArray());

        $group->setNationalite(null);
        self::assertCount(0, $group->getNationalites());
        self::assertCount(0, $canadian->getGroupes());
    }
}
