<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

final readonly class BoundingBox
{
    public function __construct(
        public float $minX,
        public float $minY,
        public float $maxX,
        public float $maxY,
    ) {
        if ($minX > $maxX) {
            throw new \InvalidArgumentException("minX ({$minX}) must be less than or equal to maxX ({$maxX})");
        }

        if ($minY > $maxY) {
            throw new \InvalidArgumentException("minY ({$minY}) must be less than or equal to maxY ({$maxY})");
        }
    }

    #[\NoDiscard]
    public function withPadding(float $padding): self
    {
        return new self(
            minX: $this->minX - $padding,
            minY: $this->minY - $padding,
            maxX: $this->maxX + $padding,
            maxY: $this->maxY + $padding,
        );
    }

    #[\NoDiscard]
    public function width(): float
    {
        return $this->maxX - $this->minX;
    }

    #[\NoDiscard]
    public function height(): float
    {
        return $this->maxY - $this->minY;
    }

    /**
     * @return array{float, float}
     */
    #[\NoDiscard]
    public function center(): array
    {
        return [
            ($this->minX + $this->maxX) / 2,
            ($this->minY + $this->maxY) / 2,
        ];
    }

    #[\NoDiscard]
    public function contains(self $other): bool
    {
        return $this->minX <= $other->minX
            && $this->minY <= $other->minY
            && $this->maxX >= $other->maxX
            && $this->maxY >= $other->maxY;
    }

    #[\NoDiscard]
    public function intersects(self $other): bool
    {
        return $this->minX <= $other->maxX
            && $this->maxX >= $other->minX
            && $this->minY <= $other->maxY
            && $this->maxY >= $other->minY;
    }

    /**
     * @return array{float, float, float, float}
     */
    #[\NoDiscard]
    public function toArray(): array
    {
        return [$this->minX, $this->minY, $this->maxX, $this->maxY];
    }

    /**
     * @param  \rectObj  $rect
     */
    public static function fromMapScript(object $rect): self
    {
        return new self(
            minX: (float) $rect->minx,
            minY: (float) $rect->miny,
            maxX: (float) $rect->maxx,
            maxY: (float) $rect->maxy,
        );
    }

    /**
     * @param  \rectObj  $rect
     */
    public function applyTo(object $rect): void
    {
        // The SWIG rectObj (MapServer 8) exposes its bounds as properties and
        // has no setExtent() method.
        $rect->minx = $this->minX;
        $rect->miny = $this->minY;
        $rect->maxx = $this->maxX;
        $rect->maxy = $this->maxY;
    }
}
