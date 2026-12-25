<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Application;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

/**
 * Typed read access to module settings. Falls back to the declared default.
 */
final class Settings
{
    public function __construct(
        private readonly SettingsSchema $schema,
        private readonly SettingsStore $store,
        private readonly Languages $languages,
    ) {}

    /**
     * @param int|null $languageId defaults to the current language, ignored for settings that are not translatable
     */
    public function get(string $name, ?int $languageId = null): mixed
    {
        $field = $this->schema->field($name);
        $stored = $this->store->read(
            $this->schema->keyOf($name),
            $field->translatable ? $languageId ?? $this->languages->currentId() : null,
        );

        return $stored === null ? $field->default : $field->fromStorage($stored);
    }

    public function string(string $name, ?int $languageId = null): string
    {
        $value = $this->get($name, $languageId);

        return is_string($value) ? $value : throw $this->mismatch($name, 'string');
    }

    public function bool(string $name): bool
    {
        $value = $this->get($name);

        return is_bool($value) ? $value : throw $this->mismatch($name, 'bool');
    }

    public function int(string $name): ?int
    {
        $value = $this->get($name);

        return $value === null || is_int($value) ? $value : throw $this->mismatch($name, 'int');
    }

    public function float(string $name): ?float
    {
        $value = $this->get($name);

        return match (true) {
            $value === null => null,
            is_int($value), is_float($value) => (float) $value,
            default => throw $this->mismatch($name, 'float'),
        };
    }

    /**
     * @return list<int|string>
     */
    public function list(string $name): array
    {
        $value = $this->get($name);

        return is_array($value) ? array_values($value) : throw $this->mismatch($name, 'list');
    }

    private function mismatch(string $name, string $expected): InvalidDefinition
    {
        return new InvalidDefinition(sprintf('Setting "%s" is not of type %s.', $name, $expected));
    }
}
