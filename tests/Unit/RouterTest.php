<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

/** Front controller routing: parameters, 404 and 405. */
final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/teams', self::class, 'index');
        $this->router->get('/teams/{id}', self::class, 'show');
        $this->router->post('/teams/{id}/claim', self::class, 'claim');
    }

    public function testStaticRouteMatches(): void
    {
        $match = $this->router->match('GET', '/teams');

        self::assertSame([self::class, 'index'], $match['handler']);
        self::assertSame([], $match['params']);
    }

    public function testRouteParameterIsExtracted(): void
    {
        $match = $this->router->match('GET', '/teams/42');

        self::assertSame([self::class, 'show'], $match['handler']);
        self::assertSame(['id' => '42'], $match['params']);
    }

    public function testNonNumericIdDoesNotMatch(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->match('GET', '/teams/abc');
    }

    public function testUnknownPathGives404(): void
    {
        try {
            $this->router->match('GET', '/nowhere');
            self::fail('Expected a 404.');
        } catch (HttpException $e) {
            self::assertSame(404, $e->status);
        }
    }

    public function testWrongMethodGives405(): void
    {
        try {
            $this->router->match('GET', '/teams/3/claim');
            self::fail('Expected a 405.');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status);
        }
    }
}
