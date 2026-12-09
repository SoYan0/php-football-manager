<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Average ratings of a starting XI per line (value object).
 */
final class TeamStrength
{
    public function __construct(
        public readonly float $goalkeeping,
        public readonly float $defence,
        public readonly float $midfield,
        public readonly float $attack,
    ) {
    }

    public function overall(): float
    {
        return ($this->goalkeeping + $this->defence + $this->midfield + $this->attack) / 4;
    }

    public function multiply(float $goalkeeping, float $defence, float $midfield, float $attack): self
    {
        return new self(
            $this->goalkeeping * $goalkeeping,
            $this->defence * $defence,
            $this->midfield * $midfield,
            $this->attack * $attack,
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self($r->float('goalkeeping'), $r->float('defence'), $r->float('midfield'), $r->float('attack'));
    }

    /**
     * @return array{goalkeeping: float, defence: float, midfield: float, attack: float}
     */
    public function toArray(): array
    {
        return [
            'goalkeeping' => round($this->goalkeeping, 2),
            'defence' => round($this->defence, 2),
            'midfield' => round($this->midfield, 2),
            'attack' => round($this->attack, 2),
        ];
    }
}
