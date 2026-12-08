<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RegisterStudentRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $name = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 50)]
        public string $className = '',
    ) {
    }
}
