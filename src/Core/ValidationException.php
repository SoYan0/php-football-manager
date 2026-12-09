<?php

declare(strict_types=1);

namespace App\Core;

use DomainException;

/**
 * Thrown by services when user input breaks a rule.
 * Carries one message per form field so the view can show it next to the field.
 */
final class ValidationException extends DomainException
{
    /**
     * @param array<string, string> $errors field => message
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
