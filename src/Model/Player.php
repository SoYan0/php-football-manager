<?php

declare(strict_types=1);

namespace App\Model;

final class Player
{
    public function __construct(
        public int $id,
        public ?int $teamId,
        public string $name,
        public Position $position,
        public int $age,
        public int $rating,
        public int $value,
        public bool $isListed = false,
        public ?int $askingPrice = null,
    ) {
    }

    public function isFreeAgent(): bool
    {
        return $this->teamId === null;
    }

    /** A player can be bought when listed by their club or when they have no club. */
    public function isAvailable(): bool
    {
        return $this->isFreeAgent() || $this->isListed;
    }

    /** Price a buyer pays: the asking price for listed players, market value for free agents. */
    public function price(): int
    {
        if (!$this->isFreeAgent() && $this->isListed && $this->askingPrice !== null) {
            return $this->askingPrice;
        }

        return $this->value;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self(
            $r->int('id'),
            $r->nullableInt('team_id'),
            $r->string('name'),
            Position::from($r->string('position')),
            $r->int('age'),
            $r->int('rating'),
            $r->int('value'),
            $r->bool('is_listed'),
            $r->nullableInt('asking_price'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'team_id' => $this->teamId,
            'name' => $this->name,
            'position' => $this->position->value,
            'age' => $this->age,
            'rating' => $this->rating,
            'value' => $this->value,
            'is_listed' => $this->isListed,
            'asking_price' => $this->askingPrice,
        ];
    }
}
