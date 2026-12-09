<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ValidationException;
use App\Model\Role;
use App\Repository\TeamRepositoryInterface;
use App\Service\AuthService;
use App\Service\Seeder;
use App\Service\TeamService;
use DomainException;
use PHPUnit\Framework\TestCase;
use Tests\Support\UsesTempDataDir;

/** FR-01 … FR-05, FR-07. */
final class AuthAndTeamServiceTest extends TestCase
{
    use UsesTempDataDir;

    public function testRegisterHashesThePasswordAndLoginWorks(): void
    {
        $auth = $this->container->get(AuthService::class);
        $user = $auth->register('Ada', 'Ada@Example.test', 'secret123', 'secret123');

        self::assertSame('ada@example.test', $user->email);
        self::assertSame(Role::Manager, $user->role);
        self::assertNotSame('secret123', $user->passwordHash);
        self::assertTrue(password_verify('secret123', $user->passwordHash));

        self::assertNotNull($auth->attempt('ada@example.test', 'secret123'));
        self::assertNull($auth->attempt('ada@example.test', 'wrong-password'));
        self::assertNull($auth->attempt('nobody@example.test', 'secret123'));
    }

    public function testRegistrationValidatesEveryField(): void
    {
        try {
            $this->container->get(AuthService::class)->register('A', 'not-an-email', 'short', 'short');
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('name', $e->errors);
            self::assertArrayHasKey('email', $e->errors);
            self::assertArrayHasKey('password', $e->errors);
        }
    }

    public function testEmailMustBeUniqueAndPasswordsMustMatch(): void
    {
        $auth = $this->container->get(AuthService::class);
        $auth->register('Ada', 'ada@example.test', 'secret123', 'secret123');

        try {
            $auth->register('Bob', 'bob@example.test', 'secret123', 'secret124');
            self::fail('Mismatched passwords must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('password_confirmation', $e->errors);
        }

        $this->expectException(ValidationException::class);
        $auth->register('Ada Two', 'ADA@example.test', 'secret123', 'secret123');
    }

    public function testManagerCanClaimOnlyOneFreeClub(): void
    {
        $this->container->get(Seeder::class)->run();
        $auth = $this->container->get(AuthService::class);
        $teams = $this->container->get(TeamService::class);
        $user = $auth->register('New Manager', 'new@example.test', 'secret123', 'secret123');

        $claimed = $teams->claim($user, 2);
        self::assertSame($user->id, $claimed->managerId);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('already manage');
        $teams->claim($user, 3);
    }

    public function testCannotClaimAClubThatHasAManagerOrAsAdmin(): void
    {
        $this->container->get(Seeder::class)->run();
        $auth = $this->container->get(AuthService::class);
        $teams = $this->container->get(TeamService::class);
        $user = $auth->register('New Manager', 'new@example.test', 'secret123', 'secret123');

        try {
            $teams->claim($user, 1); // the demo manager already runs club 1
            self::fail('Expected a DomainException.');
        } catch (DomainException $e) {
            self::assertStringContainsString('already has a manager', $e->getMessage());
        }

        $admin = $auth->attempt(Seeder::ADMIN_EMAIL, Seeder::ADMIN_PASSWORD);
        self::assertNotNull($admin);
        $this->expectException(DomainException::class);
        $teams->claim($admin, 2);
    }

    public function testFormationMustBeKnown(): void
    {
        $this->container->get(Seeder::class)->run();
        $teams = $this->container->get(TeamService::class);

        self::assertSame('4-3-3', $teams->setFormation(1, '4-3-3')->formation);
        self::assertSame('4-3-3', $this->container->get(TeamRepositoryInterface::class)->findById(1)?->formation);

        $this->expectException(ValidationException::class);
        $teams->setFormation(1, '1-1-8');
    }
}
