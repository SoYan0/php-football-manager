<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Csrf;
use App\Core\Session;
use PHPUnit\Framework\TestCase;

/** NFR security: synchronizer-token CSRF protection. */
final class CsrfTest extends TestCase
{
    private Csrf $csrf;

    protected function setUp(): void
    {
        $_SESSION = [];   // Session reads $_SESSION; no real session is started in CLI tests
        $this->csrf = new Csrf(new Session());
    }

    public function testTokenIsLongRandomAndStableWithinTheSession(): void
    {
        $token = $this->csrf->token();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame($token, $this->csrf->token());
    }

    public function testCorrectTokenIsValid(): void
    {
        self::assertTrue($this->csrf->isValid($this->csrf->token()));
    }

    public function testWrongOrEmptyTokenIsRejected(): void
    {
        $token = $this->csrf->token();

        self::assertFalse($this->csrf->isValid(''));
        self::assertFalse($this->csrf->isValid(strrev($token)));
        self::assertFalse($this->csrf->isValid($token . 'x'));
    }

    public function testNoTokenInSessionRejectsEverything(): void
    {
        self::assertFalse($this->csrf->isValid(''));
        self::assertFalse($this->csrf->isValid('anything'));
    }

    public function testRotateInvalidatesTheOldToken(): void
    {
        $old = $this->csrf->token();
        $this->csrf->rotate();

        self::assertFalse($this->csrf->isValid($old));
        self::assertNotSame($old, $this->csrf->token());
    }
}
