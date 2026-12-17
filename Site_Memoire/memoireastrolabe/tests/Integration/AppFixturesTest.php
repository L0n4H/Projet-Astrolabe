<?php

namespace App\Tests\Integration;

use App\DataFixtures\AppFixtures;
use App\Entity\Etat;
use App\Entity\TypeRessource;
use App\Tests\Support\DatabaseWebTestCase;

class AppFixturesTest extends DatabaseWebTestCase
{
    public function testFixturesProvideApplicationStatesAndResourceTypes(): void
    {
        (new AppFixtures())->load($this->entityManager);
        $this->entityManager->flush();

        self::assertSame(5, $this->entityManager->getRepository(Etat::class)->count([]));
        self::assertSame(5, $this->entityManager->getRepository(TypeRessource::class)->count([]));
        self::assertSame(
            ['Image', 'Lien', 'Youtube', 'Facebook', 'Instagram'],
            array_map(
                static function (TypeRessource $type): ?string {
                    return $type->getLabel();
                },
                $this->entityManager->getRepository(TypeRessource::class)->findBy([], ['id' => 'ASC'])
            )
        );
    }
}
