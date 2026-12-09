<?php

declare(strict_types=1);

namespace App\Model;

final class Transfer
{
    public function __construct(
        public readonly int $id,
        public readonly int $playerId,
        public readonly string $playerName,
        public readonly ?int $fromTeamId,
        public readonly ?int $toTeamId,
        public readonly int $fee,
        public readonly TransferType $type,
        public readonly string $createdAt,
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
            $r->int('player_id'),
            $r->string('player_name'),
            $r->nullableInt('from_team_id'),
            $r->nullableInt('to_team_id'),
            $r->int('fee'),
            TransferType::from($r->string('type')),
            $r->string('created_at'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'player_id' => $this->playerId,
            'player_name' => $this->playerName,
            'from_team_id' => $this->fromTeamId,
            'to_team_id' => $this->toTeamId,
            'fee' => $this->fee,
            'type' => $this->type->value,
            'created_at' => $this->createdAt,
        ];
    }
}
