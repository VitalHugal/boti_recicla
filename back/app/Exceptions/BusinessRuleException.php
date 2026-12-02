<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A request that is well-formed but violates a domain rule.
 * Rendered as JSON by the handler registered in bootstrap/app.php.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>|null  $data
     */
    public function __construct(
        string $message,
        private readonly int $status = Response::HTTP_CONFLICT,
        private readonly ?array $data = null,
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        return $this->data;
    }
}
