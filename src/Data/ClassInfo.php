<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

final readonly class ClassInfo
{
    public function __construct(
        public string $name,
        public int $index,
        public ?string $expression = null,
        public ?float $minScaleDenom = null,
        public ?float $maxScaleDenom = null,
    ) {}

    /**
     * @return array{name: string, index: int, expression: ?string, minScaleDenom: ?float, maxScaleDenom: ?float}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'index' => $this->index,
            'expression' => $this->expression,
            'minScaleDenom' => $this->minScaleDenom,
            'maxScaleDenom' => $this->maxScaleDenom,
        ];
    }
}
