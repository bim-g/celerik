<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

/**
 * A checked new step of a diagram (Diagram::newStep()): its text, shape and color (null for
 * none), the step it comes after (null for none) with that arrow's label, and the steps it
 * leads to, each with its arrow's label: ['ship' => null]. Give it an id, save it, then answer
 * with the diagram rendered again, or redirect back to its page.
 */
final class NewStep
{
    public function __construct(
        public readonly string $text,
        public readonly string $shape,
        public readonly ?string $color,
        public readonly ?string $after = null,
        public readonly ?string $afterLabel = null,
        /** @var array<string, ?string> */
        public readonly array $next = [],
    ) {
    }
}
