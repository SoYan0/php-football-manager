<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use PDOException;
use Throwable;

/**
 * Turns the usual setup mistakes (MySQL not running, wrong password, database
 * not loaded) into a message that says what to do. Never shows the password.
 */
final class DatabaseProblem
{
    /** Message for the user, or null if the error is not a setup problem. */
    public static function explain(?Throwable $error): ?string
    {
        for (; $error !== null; $error = $error->getPrevious()) {
            if ($error instanceof PDOException) {
                return self::message((int) ($error->errorInfo[1] ?? $error->getCode()));
            }
        }

        return null;
    }

    private static function message(int $code): ?string
    {
        return match ($code) {
            2002, 2003, 2005, 2006 => 'MySQL sunucusuna bağlanılamadı. MySQL\'in çalıştığını (XAMPP\'ta "Start") '
                . 've .env dosyasındaki DB_HOST ile DB_PORT değerlerini kontrol edin.',
            1044, 1045, 1698 => 'Veritabanı kullanıcı adı veya şifresi kabul edilmedi. Proje klasöründeki .env.example dosyasını '
                . '.env adıyla kopyalayıp DB_USER ve DB_PASS değerlerini yazın.',
            1049, 1146 => 'Veritabanı henüz yüklenmemiş. phpMyAdmin\'de "İçe Aktar" ile önce database/schema.sql, '
                . 'sonra database/seed.sql dosyasını yükleyin (veya "composer db:migrate" ve "composer seed" çalıştırın).',
            default => null,
        };
    }
}
