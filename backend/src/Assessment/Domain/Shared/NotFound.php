<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Shared;

final class NotFound extends DomainException
{
    public static function exam(string $id): self
    {
        return new self(sprintf('Exam "%s" was not found.', $id));
    }

    public static function student(string $id): self
    {
        return new self(sprintf('Student "%s" was not found.', $id));
    }
}
