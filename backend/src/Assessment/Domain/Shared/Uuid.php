<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Shared;

use Symfony\Component\Uid\Uuid as SymfonyUuid;

/**
 * Base value object for identifiers.
 *
 * Generating ids in the domain (instead of using database sequences) means an
 * aggregate is complete from the moment it is created, before it is saved.
 */
abstract class Uuid implements \Stringable
{
    final public function __construct(public readonly string $value)
    {
        if (!SymfonyUuid::isValid($value)) {
            throw new InvalidArgument(sprintf('"%s" is not a valid identifier.', $value));
        }
    }

    public static function generate(): static
    {
        return new static(SymfonyUuid::v7()->toRfc4122());
    }

    public function equals(self $other): bool
    {
        return $other instanceof static && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
