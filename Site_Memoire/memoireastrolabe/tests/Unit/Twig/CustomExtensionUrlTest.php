<?php

namespace App\Tests\Unit\Twig;

use App\Twig\CustomExtension;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CustomExtensionUrlTest extends WebTestCase
{
    public function testInvalidExternalResourceUrlIsRejectedWithoutNetworkAccess(): void
    {
        $extension = $this->createExtension(new MockHttpClient(new MockResponse('', ['http_code' => 404])));

        self::assertSame([false, ''], $extension->checkUrl('https://example.test/missing-image'));
    }

    public function testExternalUrlStatusIsReportedByTheHttpClient(): void
    {
        $extension = $this->createExtension(new MockHttpClient(new MockResponse('', ['http_code' => 200])));

        self::assertTrue($extension->estValide('https://example.test/resource'));
    }

    public function testLocalImageIsAcceptedAndUnescapeFilterPreservesUnicodeAndSlashes(): void
    {
        $projectRoot = dirname(__DIR__, 3);
        $imagePath = $projectRoot.'/public/coverage-test-image.png';
        file_put_contents(
            $imagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/YQAAAABJRU5ErkJggg==')
        );

        try {
            $extension = $this->createExtension(new MockHttpClient());

            self::assertSame([true, '/public/coverage-test-image.png'], $extension->checkUrl('/public/coverage-test-image.png'));
            self::assertSame("\"été / concert\"", $extension->unescape('été / concert'));
            self::assertCount(1, $extension->getFilters());
            self::assertCount(3, $extension->getFunctions());
        } finally {
            unlink($imagePath);
        }
    }

    private function createExtension(MockHttpClient $httpClient): CustomExtension
    {
        $client = static::createClient();
        $container = $client->getContainer();

        return new CustomExtension(
            $container->get(EntityManagerInterface::class),
            $container->get(AdminUrlGenerator::class),
            $httpClient
        );
    }
}
