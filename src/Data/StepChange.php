<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

/**
 * A checked change of a diagram's step (Diagram::stepChange()): its text, its shape, its color
 * (null for none), and the steps it leads to, each with its arrow's label (null for none):
 * ['done' => 'Yes', 'form' => 'No', 'mail' => null]. Save it, then answer with the diagram
 * rendered again, or redirect back to its page.
 */
final class StepChange
{
    public function __construct(
        public readonly string $text,
        public readonly string $shape,
        public readonly ?string $color,
        /** @var array<string, ?string> */
        public readonly array $next = [],
    ) {
    }
}
