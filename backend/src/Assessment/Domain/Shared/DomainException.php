<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Shared;

/**
 * Base class for every business rule violation.
 *
 * The HTTP layer translates these exceptions into 4xx responses,
 * so the domain never needs to know anything about HTTP.
 */
abstract class DomainException extends \DomainException
{
}
