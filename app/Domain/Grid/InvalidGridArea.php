<?php

declare(strict_types=1);

namespace App\Domain\Grid;

use App\Domain\Shared\DomainError;

/**
 * The error of a rectangle or a cell typed for the grid that cannot exist: a negative coordinate,
 * or no width or height.
 */
abstract class InvalidGridArea extends DomainError {}
