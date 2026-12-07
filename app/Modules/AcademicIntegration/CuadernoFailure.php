<?php

namespace App\Modules\AcademicIntegration;

use RuntimeException;

final class CuadernoFailure extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $localStatus)
    {
        parent::__construct($reason);
    }

    public static function invalidResponse(): self
    {
        return new self('cuaderno_invalid_response', 502);
    }
}
