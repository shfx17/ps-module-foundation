<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Infrastructure;

use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableRepository;
use Shfx17\PsModule\Foundation\Shared\Infrastructure\Database;

final class DbTableRepository implements TableRepository
{
    public function __construct(private readonly Database $database) {}

    public function exists(string $name): bool
    {
        return $this->database->rows(sprintf(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "%s"',
            pSQL(_DB_PREFIX_ . $name),
        )) !== [];
    }

    public function create(TableDefinition $table): void
    {
        $this->database->execute(sprintf(
            "CREATE TABLE `%s` (\n%s\n) ENGINE=%s DEFAULT CHARSET=utf8mb4",
            _DB_PREFIX_ . $table->name,
            implode(",\n", $table->definitions),
            _MYSQL_ENGINE_,
        ));
    }

    public function drop(string $name): void
    {
        $this->database->execute(sprintf('DROP TABLE IF EXISTS `%s`', _DB_PREFIX_ . $name));
    }
}
