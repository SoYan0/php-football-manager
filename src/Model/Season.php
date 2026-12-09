<?php

declare(strict_types=1);

namespace App\Model;

final class Season
{
    public function __construct(
        public readonly int $seed,
        public readonly int $totalWeeks,
        public readonly string $generatedAt,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self($r->int('seed'), $r->int('total_weeks'), $r->string('generated_at'));
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return ['seed' => $this->seed, 'total_weeks' => $this->totalWeeks, 'generated_at' => $this->generatedAt];
    }
}
