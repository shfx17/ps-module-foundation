<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Settings\Domain\Scope;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

/**
 * Keeps settings in ps_configuration. PrestaShop loads that table once per request,
 * so reading a setting does not cost a query.
 */
final class ConfigurationSettingsStore implements SettingsStore
{
    public function __construct(private readonly Languages $languages) {}

    public function has(string $key): bool
    {
        // Reading any key first makes sure the cache hasKey() relies on is loaded.
        \Configuration::get($key);

        foreach ([null, ...array_keys($this->languages->isoCodes())] as $languageId) {
            if (\Configuration::hasKey($key, $languageId)) {
                return true;
            }
        }

        return false;
    }

    public function read(string $key, ?int $languageId = null): ?string
    {
        $value = \Configuration::get($key, $languageId, null, null, null);

        return $value === null || $value === false ? null : (string) $value;
    }

    public function write(string $key, string|array $value, bool $html, Scope $scope = Scope::Current): void
    {
        $succeeded = $scope === Scope::Global
            ? \Configuration::updateGlobalValue($key, $value, $html)
            : \Configuration::updateValue($key, $value, $html);

        if (!$succeeded) {
            throw new PersistenceFailed(sprintf('Setting "%s" could not be saved.', $key));
        }
    }

    public function delete(string $key): void
    {
        if (!\Configuration::deleteByName($key)) {
            throw new PersistenceFailed(sprintf('Setting "%s" could not be deleted.', $key));
        }
    }
}
