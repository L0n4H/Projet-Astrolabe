<?php

namespace App\Tests\Unit\Controller;

use App\Controller\EvenementsController;
use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use App\Repository\GenreMusicalRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class EvenementsControllerCoverageTest extends TestCase
{
    public function testListingIgnoresEventsWithoutStartDatesWhenBuildingYearFilters(): void
    {
        $withoutDate = $this->createMock(Evenement::class);
        $withoutDate->method('getDateDebut')->willReturn(null);
        $oldest = $this->createMock(Evenement::class);
        $oldest->method('getDateDebut')->willReturn(new DateTimeImmutable('2020-01-01'));
        $newest = $this->createMock(Evenement::class);
        $newest->method('getDateDebut')->willReturn(new DateTimeImmutable('2022-01-01'));

        $eventRepository = $this->createMock(EvenementRepository::class);
        $eventRepository->expects(self::exactly(2))
            ->method('findByEtat')
            ->willReturnOnConsecutiveCalls(
                [$withoutDate, $oldest, $newest],
                [$withoutDate, $oldest, $newest]
            );
        $eventRepository->method('getTypesEvent')->willReturn([]);
        $eventRepository->method('getLieux')->willReturn([]);
        $genreRepository = $this->createMock(GenreMusicalRepository::class);
        $genreRepository->method('findByEtat')->with(1)->willReturn([]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnMap([
            [Evenement::class, $eventRepository],
            [\App\Entity\GenreMusical::class, $genreRepository],
        ]);
        $controller = new class extends EvenementsController {
            public array $renderedParameters = [];

            protected function render(string $view, array $parameters = [], ?Response $response = null): Response
            {
                $this->renderedParameters = $parameters;

                return new Response();
            }
        };

        self::assertSame(200, $controller->accueil($entityManager, 1)->getStatusCode());
        self::assertSame([2020, 2021, 2022], $controller->renderedParameters['dates']);
        self::assertSame(3, $controller->renderedParameters['countOfEntity']);
    }
}
