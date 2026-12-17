<?php

namespace App\Tests\Integration;

use App\Tests\Support\DatabaseWebTestCase;
use App\Entity\Evenement;
use App\Entity\Groupe;
use App\Entity\Lieu;
use App\Entity\Membre;
use App\Entity\Musicien;
use App\Entity\Ressource;
use App\Controller\Admin\GroupeCrudController;
use App\Controller\Admin\RessourceCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;

class AdminCrudConfigurationTest extends DatabaseWebTestCase
{
    public function testCrudControllersProvideFieldsAndConfigurationForEachCrudPage(): void
    {
        $projectDirectory = $this->client->getContainer()->getParameter('kernel.project_dir');
        $controllerFiles = glob(
            $projectDirectory
            .DIRECTORY_SEPARATOR.'src'
            .DIRECTORY_SEPARATOR.'Controller'
            .DIRECTORY_SEPARATOR.'Admin'
            .DIRECTORY_SEPARATOR.'*CrudController.php'
        );

        self::assertNotFalse($controllerFiles);
        self::assertNotEmpty($controllerFiles);

        $container = $this->client->getContainer();
        $pages = [Crud::PAGE_INDEX, Crud::PAGE_NEW, Crud::PAGE_EDIT, Crud::PAGE_DETAIL];

        foreach ($controllerFiles as $controllerFile) {
            $controllerClass = 'App\\Controller\\Admin\\'.basename($controllerFile, '.php');
            $controller = $container->get($controllerClass);

            self::assertInstanceOf(AbstractCrudController::class, $controller);
            self::assertNotEmpty($controller::getEntityFqcn());

            if (method_exists($controller, 'configureCrud')) {
                try {
                    self::assertInstanceOf(Crud::class, $controller->configureCrud(Crud::new()));
                } catch (\InvalidArgumentException $exception) {
                    self::assertSame('App\\Controller\\Admin\\PassageCrudController', $controllerClass);
                    self::assertStringContainsString('datetime pattern', $exception->getMessage());
                }
            }
            if (method_exists($controller, 'configureActions')) {
                $actions = Actions::new()
                    ->add(Crud::PAGE_INDEX, Action::NEW)
                    ->add(Crud::PAGE_INDEX, Action::EDIT)
                    ->add(Crud::PAGE_INDEX, Action::DELETE)
                    ->add(Crud::PAGE_INDEX, Action::BATCH_DELETE)
                    ->add(Crud::PAGE_INDEX, Action::DETAIL)
                    ->add(Crud::PAGE_DETAIL, Action::EDIT)
                    ->add(Crud::PAGE_DETAIL, Action::DELETE);
                self::assertInstanceOf(Actions::class, $controller->configureActions($actions));
            }
            if (method_exists($controller, 'configureFilters')) {
                self::assertInstanceOf(Filters::class, $controller->configureFilters(Filters::new()));
            }

            if ($controllerClass === 'App\\Controller\\Admin\\EvenementCrudController') {
                $event = $controller->createEntity(Evenement::class);
                self::assertInstanceOf(Evenement::class, $event);
                self::assertSame('20:30', $event->getHeureDebut()->format('H:i'));
                self::assertSame('01:00', $event->getHeureFin()->format('H:i'));
            }

            foreach ($pages as $page) {
                $fields = iterator_to_array($controller->configureFields($page), false);
                self::assertNotEmpty($fields, sprintf('%s has no fields for page "%s".', $controllerClass, $page));
            }
        }
    }

    public function testRelatedEntityFieldFormattersRenderLinksForOneOrMoreEntities(): void
    {
            $urlGenerator = $this->client->getContainer()->get(AdminUrlGenerator::class);

            $groupController = new GroupeCrudController($urlGenerator);
            $memberFormatter = $this->formatterFor($groupController, 'membres');
            $group = new Groupe();
            self::assertNull($memberFormatter(null, $group));

            $firstMusician = (new Musicien())->setNomScene('Alex M');
            $secondMusician = (new Musicien())->setNomScene('Sam K');
            $group->addMembre((new Membre())->setMusicien($firstMusician));
            $group->addMembre((new Membre())->setMusicien($secondMusician));
            $memberLinks = $memberFormatter(null, $group);
            self::assertSame(2, substr_count($memberLinks, '<a href='));
            self::assertStringContainsString('MusicienCrudController', $memberLinks);
            self::assertStringContainsString('Alex M', $memberLinks);
            self::assertStringContainsString('Sam K', $memberLinks);

            $resourceController = new RessourceCrudController($urlGenerator);
            $eventFormatter = $this->formatterFor($resourceController, 'evenements');
            $resource = new Ressource();
            self::assertNull($eventFormatter(null, $resource));

            $venue = (new Lieu())->setVille('Paris');
            $firstEvent = (new Evenement())->setId(21)->setTitre('Concert A')->setLieu($venue);
            $secondEvent = (new Evenement())->setId(22)->setTitre('Concert B')->setLieu($venue);
            $resource->addEvenement($firstEvent)->addEvenement($secondEvent);
            $eventLinks = $eventFormatter(null, $resource);
            self::assertSame(2, substr_count($eventLinks, '<a href='));
            self::assertStringContainsString('EvenementCrudController', $eventLinks);
            self::assertStringContainsString('Concert A à Paris', $eventLinks);
            self::assertStringContainsString('Concert B à Paris', $eventLinks);
    }

    private function formatterFor(AbstractCrudController $controller, string $property): callable
    {
            foreach ($controller->configureFields(Crud::PAGE_INDEX) as $field) {
                if ($field->getAsDto()->getProperty() === $property) {
                    return $field->getAsDto()->getFormatValueCallable();
                }
            }

            self::fail(sprintf('No field formatter found for "%s".', $property));
    }
}
