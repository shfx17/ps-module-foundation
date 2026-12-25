<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Domain;

interface SettingsStore
{
    public function has(string $key): bool;

    /**
     * @return string|null null when nothing is stored
     */
    public function read(string $key, ?int $languageId = null): ?string;

    /**
     * @param string|array<int, string> $value one value, or values indexed by language id
     */
    public function write(string $key, string|array $value, bool $html, Scope $scope = Scope::Current): void;

    public function delete(string $key): void;
}
