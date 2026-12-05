<?php

namespace App\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ApplicationFormTypesTest extends TestCase
{
    public function testEveryApplicationFormTypeDeclaresItsFieldsAndOptions(): void
    {
        $formFiles = glob(dirname(__DIR__, 2).'/src/Form/*Type.php');

        self::assertNotFalse($formFiles);
        self::assertNotEmpty($formFiles);

        foreach ($formFiles as $formFile) {
            $formType = 'App\\Form\\'.basename($formFile, '.php');
            $type = new $formType();
            $fields = [];
            $builder = $this->createMock(FormBuilderInterface::class);
            $builder->method('add')->willReturnCallback(
                static function ($child, $type = null, array $options = []) use (&$fields, $builder) {
                    $fields[$child] = [$type, $options];

                    return $builder;
                }
            );

            $type->buildForm($builder, []);
            $optionsResolver = new OptionsResolver();
            $type->configureOptions($optionsResolver);
            $optionsResolver->resolve();

            self::assertNotEmpty($fields, sprintf('%s did not declare any fields.', $formType));
        }
    }
}
