<?php

declare(strict_types=1);

namespace App\Model;

final class Team
{
    public function __construct(
        public int $id,
        public string $name,
        public string $shortName,
        public string $city,
        public int $budget,
        public string $formation,
        public ?int $managerId = null,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self(
            $r->int('id'),
            $r->string('name'),
            $r->string('short_name'),
            $r->string('city'),
            $r->int('budget'),
            $r->string('formation'),
            $r->nullableInt('manager_id'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'short_name' => $this->shortName,
            'city' => $this->city,
            'budget' => $this->budget,
            'formation' => $this->formation,
            'manager_id' => $this->managerId,
        ];
    }
}
