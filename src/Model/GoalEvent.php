<?php

declare(strict_types=1);

namespace App\Model;

final class GoalEvent
{
    public function __construct(
        public readonly int $minute,
        public readonly int $teamId,
        public readonly int $playerId,
        public readonly string $playerName,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self($r->int('minute'), $r->int('team_id'), $r->int('player_id'), $r->string('player_name'));
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'minute' => $this->minute,
            'team_id' => $this->teamId,
            'player_id' => $this->playerId,
            'player_name' => $this->playerName,
        ];
    }
}
