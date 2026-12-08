<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Submission;

use App\Assessment\Domain\Shared\DomainException;

final class AlreadySubmitted extends DomainException
{
    public static function for(string $studentName, string $examTitle): self
    {
        return new self(sprintf('%s already has a result for "%s".', $studentName, $examTitle));
    }
}
