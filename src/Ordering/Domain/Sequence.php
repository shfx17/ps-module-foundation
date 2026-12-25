<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Ordering\Domain;

/**
 * An ordered list of entity ids.
 */
final class Sequence
{
    /**
     * @param list<int> $ids
     */
    private function __construct(private readonly array $ids) {}

    /**
     * @param array<int, int> $positions positions indexed by entity id, may contain gaps and duplicates
     */
    public static function fromPositions(array $positions): self
    {
        $ids = array_keys($positions);
        usort($ids, static fn(int $a, int $b): int => [$positions[$a], $a] <=> [$positions[$b], $b]);

        return new self($ids);
    }

    /**
     * Reorders the visible entities among the places they already occupy. Entities that
     * are not visible, because of paging or filters, keep theirs.
     */
    public function rearrange(int ...$visibleIds): self
    {
        $moved = array_values(array_intersect(array_unique($visibleIds), $this->ids));
        $isMoved = array_flip($moved);
        $ids = [];
        $next = 0;

        foreach ($this->ids as $id) {
            $ids[] = isset($isMoved[$id]) ? $moved[$next++] : $id;
        }

        return new self($ids);
    }

    /**
     * @param array<int, int> $current positions indexed by entity id
     *
     * @return array<int, int> only the positions that have to change
     */
    public function changesFrom(array $current): array
    {
        return array_diff_assoc(array_flip($this->ids), $current);
    }

    /**
     * @return list<int>
     */
    public function toArray(): array
    {
        return $this->ids;
    }
}
