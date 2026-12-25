<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Shared\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;

/**
 * Makes \Db fail consistently: outside of debug mode it reports errors by returning false.
 */
final class Database
{
    public function execute(string $sql): void
    {
        $db = \Db::getInstance();

        try {
            $succeeded = $db->execute($sql);
        } catch (\PrestaShopException $exception) {
            throw new PersistenceFailed($exception->getMessage(), 0, $exception);
        }

        if (!$succeeded) {
            throw new PersistenceFailed('Query failed: ' . $db->getMsgError());
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $sql): array
    {
        $db = \Db::getInstance();

        try {
            $rows = $db->executeS($sql, true, false);
        } catch (\PrestaShopException $exception) {
            throw new PersistenceFailed($exception->getMessage(), 0, $exception);
        }

        if (!is_array($rows)) {
            throw new PersistenceFailed('Query failed: ' . $db->getMsgError());
        }

        return array_values($rows);
    }
}
