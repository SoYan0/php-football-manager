<?php

declare(strict_types=1);

namespace App\Model;

final class Fixture
{
    public function __construct(
        public int $id,
        public int $week,
        public int $homeTeamId,
        public int $awayTeamId,
        public bool $played = false,
    ) {
    }

    public function involves(int $teamId): bool
    {
        return $this->homeTeamId === $teamId || $this->awayTeamId === $teamId;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self(
            $r->int('id'),
            $r->int('week'),
            $r->int('home_team_id'),
            $r->int('away_team_id'),
            $r->bool('played'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'week' => $this->week,
            'home_team_id' => $this->homeTeamId,
            'away_team_id' => $this->awayTeamId,
            'played' => $this->played,
        ];
    }
}
