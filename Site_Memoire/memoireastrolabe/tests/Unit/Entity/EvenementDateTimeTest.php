<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Evenement;
use PHPUnit\Framework\TestCase;

class EvenementDateTimeTest extends TestCase
{
    public function testDefaultHoursAreIndependentFromEventDates(): void
    {
        $event = new Evenement();

        self::assertSame('20:30', $event->getHeureDebut()->format('H:i'));
        self::assertSame('01:00', $event->getHeureFin()->format('H:i'));

        $start = new \DateTimeImmutable('2025-08-14');
        $end = new \DateTimeImmutable('2025-08-16');
        $event->setDateDebut($start)->setDateFin($end);

        self::assertSame($start, $event->getDateDebut());
        self::assertSame($end, $event->getDateFin());
        self::assertSame('20:30', $event->getHeureDebut()->format('H:i'));
        self::assertSame('01:00', $event->getHeureFin()->format('H:i'));

        $event->setHeureDebut(new \DateTimeImmutable('18:45'))
            ->setHeureFin(new \DateTimeImmutable('23:15'));

        self::assertSame('2025-08-14', $event->getDateDebut()->format('Y-m-d'));
        self::assertSame('2025-08-16', $event->getDateFin()->format('Y-m-d'));
        self::assertSame('18:45', $event->getHeureDebut()->format('H:i'));
        self::assertSame('23:15', $event->getHeureFin()->format('H:i'));
    }
}
