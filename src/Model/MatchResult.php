<?php

declare(strict_types=1);

namespace App\Model;

final class MatchResult
{
    /**
     * @param list<GoalEvent> $events
     */
    public function __construct(
        public readonly int $fixtureId,
        public readonly int $homeGoals,
        public readonly int $awayGoals,
        public readonly int $seed,
        public readonly string $homeFormation,
        public readonly string $awayFormation,
        public readonly TeamStrength $homeStrength,
        public readonly TeamStrength $awayStrength,
        public readonly array $events,
        public readonly string $playedAt,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);
        $events = [];
        foreach ($r->array('events') as $event) {
            if (is_array($event)) {
                $events[] = GoalEvent::fromArray($event);
            }
        }

        return new self(
            $r->int('fixture_id'),
            $r->int('home_goals'),
            $r->int('away_goals'),
            $r->int('seed'),
            $r->string('home_formation'),
            $r->string('away_formation'),
            TeamStrength::fromArray($r->array('home_strength')),
            TeamStrength::fromArray($r->array('away_strength')),
            $events,
            $r->string('played_at'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'fixture_id' => $this->fixtureId,
            'home_goals' => $this->homeGoals,
            'away_goals' => $this->awayGoals,
            'seed' => $this->seed,
            'home_formation' => $this->homeFormation,
            'away_formation' => $this->awayFormation,
            'home_strength' => $this->homeStrength->toArray(),
            'away_strength' => $this->awayStrength->toArray(),
            'events' => array_map(static fn (GoalEvent $e): array => $e->toArray(), $this->events),
            'played_at' => $this->playedAt,
        ];
    }
}
