<?php

declare(strict_types=1);

namespace App\Domain\FloorPlan;

use App\Domain\Grid\CellKind;

/**
 * The mapper's strategy that decides which kind of cell a pixel of a floor plan stands for.
 */
interface ColorClassifier
{
    /**
     * Tells the kind of cell drawn in this color.
     */
    public function classify(Color $color): CellKind;
}
