<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Shared\InvalidArgument;
use App\Assessment\Domain\Student\StudentId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    #[Test]
    public function it_rejects_values_that_are_not_uuids(): void
    {
        $this->expectException(InvalidArgument::class);

        new ExamId('not-a-uuid');
    }

    #[Test]
    public function ids_of_different_types_are_never_equal(): void
    {
        $examId = ExamId::generate();

        self::assertTrue($examId->equals(new ExamId($examId->value)));
        self::assertFalse($examId->equals(new StudentId($examId->value)));
    }
}
