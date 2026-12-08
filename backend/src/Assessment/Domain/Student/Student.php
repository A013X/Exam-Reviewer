<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Student;

use App\Assessment\Domain\Shared\InvalidArgument;

final class Student
{
    private function __construct(
        private readonly StudentId $id,
        private readonly string $name,
        private readonly string $className,
    ) {
        if ('' === $name) {
            throw new InvalidArgument('A student needs a name.');
        }
        if ('' === $className) {
            throw new InvalidArgument('A student needs a class, for example "Year 9A".');
        }
    }

    public static function register(StudentId $id, string $name, string $className): self
    {
        return new self($id, trim($name), trim($className));
    }

    public static function restore(StudentId $id, string $name, string $className): self
    {
        return new self($id, $name, $className);
    }

    public function id(): StudentId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function className(): string
    {
        return $this->className;
    }
}
