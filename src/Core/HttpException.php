<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Thrown by controllers to stop a request with an HTTP error page.
 */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Sayfa bulunamadı.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'Bu işlem için yetkiniz yok.'): self
    {
        return new self(403, $message);
    }

    public static function badRequest(string $message): self
    {
        return new self(400, $message);
    }
}
