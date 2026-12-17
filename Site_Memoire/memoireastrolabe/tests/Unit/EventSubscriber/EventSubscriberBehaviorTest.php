<?php

namespace App\Tests\Unit\EventSubscriber;

use App\Entity\CategorieMusicale;
use App\Entity\GenreMusical;
use App\Entity\Membre;
use App\Entity\Musicien;
use App\Entity\Groupe;
use App\Entity\Passage;
use App\Entity\User;
use App\EventSubscriber\EasyAdminSubscriber;
use App\EventSubscriber\MembreListener;
use App\EventSubscriber\PassageListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityPersistedEvent;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

class EventSubscriberBehaviorTest extends TestCase
{
    public function testEasyAdminSubscriberHashesPasswordsAndSynchronizesCategoryUpdates(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $hasher = new class implements UserPasswordHasherInterface {
            public int $calls = 0;

            public function hashPassword(PasswordAuthenticatedUserInterface $user, string $plainPassword): string
            {
                $this->calls++;

                return 'hashed-secret';
            }

            public function isPasswordValid(PasswordAuthenticatedUserInterface $user, string $plainPassword): bool
            {
                return false;
            }

            public function needsRehash(PasswordAuthenticatedUserInterface $user): bool
            {
                return false;
            }
        };
        $requestStack = new RequestStack();
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack->push($request);
        $subscriber = new EasyAdminSubscriber($entityManager, $hasher, $requestStack);

        self::assertSame([
            \EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent::class => ['afterEntityUpdatedEvent'],
            BeforeEntityPersistedEvent::class => ['beforeEntityPersistedEvent'],
        ], EasyAdminSubscriber::getSubscribedEvents());

        $user = (new User())->setPlainPassword('new-secret');
        $entityManager->expects(self::exactly(2))->method('flush');

        $beforePersisted = new BeforeEntityPersistedEvent($user);
        $subscriber->beforeEntityPersistedEvent($beforePersisted);
        self::assertSame('hashed-secret', $user->getPassword());
        self::assertSame('', $user->getPlainPassword());
        self::assertSame(1, $hasher->calls);

        $user->setPlainPassword('new-secret');
        $afterUpdated = new AfterEntityUpdatedEvent($user);
        $subscriber->afterEntityUpdatedEvent($afterUpdated);
        self::assertSame('hashed-secret', $user->getPassword());
        self::assertSame('', $user->getPlainPassword());
        self::assertSame(2, $hasher->calls);
        self::assertSame(
            ['Utilisateur modifié avec succès.'],
            $request->getSession()->getFlashBag()->get('success')
        );

        $category = (new CategorieMusicale())->setNom('Musiques actuelles');
        $genre = (new GenreMusical())->setNom('Jazz');
        $category->setCategoriePrincipale($genre);
        $categoryUpdated = new AfterEntityUpdatedEvent($category);
        $subscriber->afterEntityUpdatedEvent($categoryUpdated);
        self::assertTrue($genre->getCategorieMusicales()->contains($category));

        $otherEntity = new BeforeEntityPersistedEvent(new CategorieMusicale());
        $subscriber->beforeEntityPersistedEvent($otherEntity);
    }

    public function testMembreListenerRemovesOnlyIncompleteMemberships(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $member = new Membre();
        $entityManager->expects(self::once())->method('remove')->with($member);

        $listener = new MembreListener($entityManager);
        $listener->postUpdate($member, $this->createMock(LifecycleEventArgs::class));

        $completeMember = (new Membre())
            ->setMusicien(new Musicien())
            ->setGroupe(new Groupe());
        $listener->postUpdate($completeMember, $this->createMock(LifecycleEventArgs::class));
    }

    public function testPassageListenerRemovesOnlyIncompletePassages(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $passage = new Passage();
        $entityManager->expects(self::once())->method('remove')->with($passage);

        $listener = new PassageListener($entityManager);
        $listener->postUpdate($passage, $this->createMock(LifecycleEventArgs::class));

        $completePassage = (new Passage())
            ->setEvenement(new \App\Entity\Evenement())
            ->setGroupe(new Groupe());
        $listener->postUpdate($completePassage, $this->createMock(LifecycleEventArgs::class));
    }
}
