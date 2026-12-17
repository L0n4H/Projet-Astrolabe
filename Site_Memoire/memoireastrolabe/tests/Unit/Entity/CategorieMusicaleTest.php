<?php

namespace App\Tests\Unit\Entity;

use App\Entity\CategorieMusicale;
use App\Entity\Etat;
use App\Entity\GenreMusical;
use PHPUnit\Framework\TestCase;

class CategorieMusicaleTest extends TestCase
{
    public function testCategoryKeepsItsGenresAndPrincipalGenreConsistent(): void
    {
        $visibleState = $this->createConfiguredMock(Etat::class, ['getId' => 1]);
        $hiddenState = $this->createConfiguredMock(Etat::class, ['getId' => 2]);
        $category = (new CategorieMusicale())->setNom('Musiques actuelles');
        $visibleGenre = (new GenreMusical())->setNom('Rock')->setEtat($visibleState);
        $hiddenGenre = (new GenreMusical())->setNom('Secret')->setEtat($hiddenState);

        $category->addGenreMusical($visibleGenre)->addGenreMusical($visibleGenre)->addGenreMusical($hiddenGenre);
        self::assertSame('Musiques actuelles', $category->getNom());
        self::assertSame([$visibleGenre], $category->getVisibleGenresMusicaux());

        $category->setCategoriePrincipale($visibleGenre);
        self::assertSame($visibleGenre, $category->getCategoriePrincipale());
        self::assertTrue($visibleGenre->getCategorieMusicales()->contains($category));
        $category->preUpdate();
        $category->removeGenreMusical($hiddenGenre);
        self::assertCount(0, $category->getGenresMusicaux()->filter(
            static function (GenreMusical $genre) use ($hiddenGenre): bool {
                return $genre === $hiddenGenre;
            }
        ));
    }
}
