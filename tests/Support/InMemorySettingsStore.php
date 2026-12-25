<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Settings\Domain\Scope;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;

final class InMemorySettingsStore implements SettingsStore
{
    /** @var array<string, string|array<int, string>> */
    public array $values = [];

    /** @var list<string> */
    public array $htmlKeys = [];

    public ?Scope $lastScope = null;

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

    public function read(string $key, ?int $languageId = null): ?string
    {
        $value = $this->values[$key] ?? null;

        return is_array($value) ? $value[$languageId] ?? null : $value;
    }

    public function write(string $key, string|array $value, bool $html, Scope $scope = Scope::Current): void
    {
        $this->values[$key] = $value;
        $this->lastScope = $scope;

        if ($html) {
            $this->htmlKeys[] = $key;
        }
    }

    public function delete(string $key): void
    {
        unset($this->values[$key]);
    }
}
