<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\BaseUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The app must work from whatever folder it is copied to. */
final class BaseUrlTest extends TestCase
{
    protected function tearDown(): void
    {
        BaseUrl::set('');
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function requests(): array
    {
        return [
            'built-in server' => ['/standings', '/index.php', '', '/standings'],
            'built-in server with router script' => ['/standings', '/standings', '', '/standings'],
            'virtual host home' => ['/', '/index.php', '', '/'],
            'htdocs, public in the address' => ['/fm/public/teams/3', '/fm/public/index.php', '/fm/public', '/teams/3'],
            'htdocs, home of public' => ['/fm/public/', '/fm/public/index.php', '/fm/public', '/'],
            'htdocs, root .htaccess' => ['/fm/teams/3', '/fm/public/index.php', '/fm', '/teams/3'],
            'project copied directly into htdocs' => ['/teams/3', '/public/index.php', '', '/teams/3'],
            'deep folder with spaces' => ['/ödev 3/fm/login/', '/ödev 3/fm/public/index.php', '/ödev 3/fm', '/login'],
            'index.php written in the address' => ['/fm/public/index.php/login', '/fm/public/index.php', '/fm/public', '/login'],
        ];
    }

    #[DataProvider('requests')]
    public function testFindsTheFolderAndTheAppPath(string $path, string $script, string $base, string $appPath): void
    {
        self::assertSame($base, BaseUrl::detect($path, $script));
        self::assertSame($appPath, BaseUrl::strip($path, $base));
    }

    public function testUrlAddsTheEncodedFolder(): void
    {
        self::assertSame('/teams/3', url('/teams/3'));

        BaseUrl::set('/php ödev/fm');
        self::assertSame('/php%20%C3%B6dev/fm/teams/3', url('/teams/3'));
    }
}
