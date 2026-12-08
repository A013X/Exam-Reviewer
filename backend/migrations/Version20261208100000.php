<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create exams, students and submissions tables';
    }

    public function up(Schema $schema): void
    {
        // Questions live inside the exam row as JSONB: they are always read and
        // written together with their exam (same aggregate), so a separate
        // table would only add joins.
        $this->addSql(<<<'SQL'
            CREATE TABLE exams (
                id UUID PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                subject VARCHAR(100) NOT NULL,
                questions JSONB NOT NULL,
                created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE students (
                id UUID PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                class_name VARCHAR(50) NOT NULL
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE submissions (
                id UUID PRIMARY KEY,
                exam_id UUID NOT NULL REFERENCES exams (id),
                student_id UUID NOT NULL REFERENCES students (id),
                answers JSONB NOT NULL,
                correct_by_question JSONB NOT NULL,
                score INT NOT NULL CHECK (score >= 0),
                max_score INT NOT NULL CHECK (max_score > 0),
                submitted_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
                -- The database also protects the "one result per exam" rule,
                -- in case two requests arrive at the same time.
                CONSTRAINT one_submission_per_student UNIQUE (exam_id, student_id)
            )
            SQL);
        $this->addSql('CREATE INDEX submissions_student_idx ON submissions (student_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE submissions');
        $this->addSql('DROP TABLE students');
        $this->addSql('DROP TABLE exams');
    }
}
