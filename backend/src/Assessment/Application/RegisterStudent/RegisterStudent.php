<?php

declare(strict_types=1);

namespace App\Assessment\Application\RegisterStudent;

final readonly class RegisterStudent
{
    public function __construct(
        public string $name,
        public string $className,
    ) {
    }
}
