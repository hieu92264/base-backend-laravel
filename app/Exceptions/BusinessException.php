<?php

namespace App\Exceptions;

use Exception;

class BusinessException extends Exception
{
    public function __construct(
        string $message = 'Business rule violation.',
        protected int $status = 422,
        protected mixed $errors = null
    ) {
        parent::__construct($message, $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errors(): mixed
    {
        return $this->errors;
    }
}
