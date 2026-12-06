<?php

namespace App\Tests\Unit\Twig;

use App\Twig\CustomExtension;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CoverageImageStreamWrapper
{
    public $context;
    private $content;
    private $position = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/YQAAAABJRU5ErkJggg==');

        return true;
    }

    public function stream_read(int $count): string
    {
        $data = substr($this->content, $this->position, $count);
        $this->position += strlen($data);

        return $data;
    }

    public function stream_eof(): bool
    {
        return $this->position >= strlen($this->content);
    }

    public function stream_stat(): array
    {
        return [];
    }
}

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

    public function testExternalUrlRequestExceptionsAreRejected(): void
    {
        $extension = $this->createExtension(new MockHttpClient(static function (): MockResponse {
            throw new \RuntimeException('Connection failed.');
        }));

        self::assertFalse($extension->estValide('https://example.test/unavailable'));
    }

    public function testYoutubeLinkIsConvertedToAnEmbedUrl(): void
    {
        $extension = $this->createExtension(new MockHttpClient(new MockResponse('', ['http_code' => 200])));

        stream_wrapper_unregister('http');
        stream_wrapper_register('http', CoverageImageStreamWrapper::class);
        try {
            self::assertSame(
                [true, 'http://youtube.test/embed/video123'],
                $extension->checkUrl('http://youtube.test/watch?v=video123&list=playlist')
            );
        } finally {
            stream_wrapper_restore('http');
        }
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
