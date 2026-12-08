<?php

declare(strict_types=1);

namespace App\Assessment\Application\RegisterStudent;

use App\Assessment\Domain\Student\Student;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Student\StudentRepository;

final readonly class RegisterStudentHandler
{
    public function __construct(private StudentRepository $students)
    {
    }

    public function __invoke(RegisterStudent $command): StudentId
    {
        $student = Student::register(StudentId::generate(), $command->name, $command->className);
        $this->students->save($student);

        return $student->id();
    }
}
