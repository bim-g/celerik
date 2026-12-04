<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FlowStepRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A step of the editable diagram: its text, shape and color, and next, the steps it leads to
 * with their arrows' labels ([3 => 'Yes', 4 => 'No']), saved as JSON.
 */
#[ORM\Entity(repositoryClass: FlowStepRepository::class)]
class FlowStep
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param array<int|string, ?string> $next
     */
    public function __construct(
        #[ORM\Column(length: 200)]
        private string $text,
        #[ORM\Column(length: 20)]
        private string $shape = 'box',
        #[ORM\Column(length: 20, nullable: true)]
        private ?string $color = null,
        #[ORM\Column(type: Types::JSON)]
        private array $next = [],
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @param array<int|string, ?string> $next
     */
    public function change(string $text, string $shape, ?string $color, array $next): void
    {
        $this->text = $text;
        $this->shape = $shape;
        $this->color = $color;
        $this->next = $next;
    }

    public function leadTo(int $step, ?string $label): void
    {
        $this->next[$step] = $label;
    }

    public function forget(int $step): void
    {
        unset($this->next[$step]);
    }

    /**
     * The row Diagram::fromRows() reads.
     *
     * @return array{id: ?int, text: string, shape: string, color: ?string, next: array<int|string, ?string>}
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id, 'text' => $this->text, 'shape' => $this->shape,
            'color' => $this->color, 'next' => $this->next,
        ];
    }
}
