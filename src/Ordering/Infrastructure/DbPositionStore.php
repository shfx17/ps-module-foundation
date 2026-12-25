<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Ordering\Infrastructure;

use Shfx17\PsModule\Foundation\Ordering\Domain\PositionStore;
use Shfx17\PsModule\Foundation\Shared\Infrastructure\Database;

final class DbPositionStore implements PositionStore
{
    private const ROWS_PER_QUERY = 500;

    public function __construct(
        private readonly Database $database,
        private readonly string $table,
        private readonly string $identifier,
    ) {}

    public function all(): array
    {
        $rows = $this->database->rows(sprintf(
            'SELECT `%s` AS id, `position` FROM `%s`',
            bqSQL($this->identifier),
            $this->tableName(),
        ));

        return array_map(intval(...), array_column($rows, 'position', 'id'));
    }

    public function highest(): ?int
    {
        $rows = $this->database->rows(sprintf('SELECT MAX(`position`) AS highest FROM `%s`', $this->tableName()));
        $highest = $rows[0]['highest'] ?? null;

        return $highest === null ? null : (int) $highest;
    }

    public function save(array $positions): void
    {
        $identifier = bqSQL($this->identifier);

        foreach (array_chunk($positions, self::ROWS_PER_QUERY, true) as $chunk) {
            $cases = '';

            foreach ($chunk as $id => $position) {
                $cases .= sprintf(' WHEN %d THEN %d', $id, $position);
            }

            $this->database->execute(sprintf(
                'UPDATE `%s` SET `position` = CASE `%s`%s END WHERE `%s` IN (%s)',
                $this->tableName(),
                $identifier,
                $cases,
                $identifier,
                implode(',', array_map(intval(...), array_keys($chunk))),
            ));
        }
    }

    private function tableName(): string
    {
        return bqSQL(_DB_PREFIX_ . $this->table);
    }
}
