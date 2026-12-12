<?php

namespace App\Core\Exceptions;

use RuntimeException;

/**
 * Thrown when a request is valid in shape but breaks a business rule
 * (e.g. delivering a cancelled order). Rendered as HTTP 422 for the API
 * and as a flash error in the dashboard.
 */
class BusinessRuleException extends RuntimeException
{
    public static function because(string $message): self
    {
        return new self($message);
    }
}
