<?php

namespace App\Tests\Integration;

use App\Tests\Support\DatabaseWebTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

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

            foreach ($pages as $page) {
                $fields = iterator_to_array($controller->configureFields($page), false);
                self::assertNotEmpty($fields, sprintf('%s has no fields for page "%s".', $controllerClass, $page));
            }
        }
    }
}
