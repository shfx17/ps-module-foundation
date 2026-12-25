<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application\Operation;

use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Install\Application\Operation;
use Shfx17\PsModule\Foundation\Settings\Domain\Scope;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

/**
 * Stores the default of a setting, never overwriting a value that is already there.
 */
final class SeedSetting implements Operation
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly Languages $languages,
        private readonly string $key,
        private readonly Field $field,
    ) {}

    public function describe(): string
    {
        return sprintf('setting "%s"', $this->key);
    }

    public function execute(): bool
    {
        if ($this->store->has($this->key)) {
            return false;
        }

        $default = $this->field->toStorage($this->field->default);

        $this->store->write(
            $this->key,
            $this->field->translatable ? array_map(static fn(): string => $default, $this->languages->isoCodes()) : $default,
            $this->field->type->isStoredAsHtml(),
            Scope::Global,
        );

        return true;
    }

    public function undo(): void
    {
        $this->store->delete($this->key);
    }
}
