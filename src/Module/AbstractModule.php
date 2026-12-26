<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Module;

use Shfx17\PsModule\Foundation\Install\Domain\InstallationFailed;
use Shfx17\PsModule\Foundation\Install\Domain\ModuleBlueprint;
use Shfx17\PsModule\Foundation\Settings\Application\Settings;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;

abstract class AbstractModule extends \Module
{
    private ?Foundation $foundation = null;
    private ?SettingsSchema $schema = null;

    /**
     * Tables, tabs and hooks to create on installation and remove on uninstallation.
     */
    protected function blueprint(): ModuleBlueprint
    {
        return new ModuleBlueprint();
    }

    /**
     * Settings of the module. Defaults are stored on installation.
     */
    protected function defineSettings(): SettingsSchema
    {
        return new SettingsSchema(strtoupper((string) $this->name));
    }

    final public function settingsSchema(): SettingsSchema
    {
        return $this->schema ??= $this->defineSettings();
    }

    final public function settings(): Settings
    {
        return $this->foundation()->settings();
    }

    final public function foundation(): Foundation
    {
        return $this->foundation ??= new Foundation($this, $this->settingsSchema());
    }

    public function install(): bool
    {
        if (!parent::install()) {
            return false;
        }

        if (!$this->applyBlueprint()) {
            parent::uninstall();

            return false;
        }

        return true;
    }

    /**
     * Creates whatever the blueprint and the settings declare and the shop does not have yet.
     *
     * Call it from upgrade scripts. What already exists is left alone, so columns of existing
     * tables have to be changed by the script itself. After a failure everything this call
     * created is removed again, and the reasons are added to getErrors() and to PrestaShop's logs.
     */
    final public function applyBlueprint(): bool
    {
        try {
            $this->foundation()->installer($this->blueprint())->install();
        } catch (InstallationFailed $exception) {
            array_push($this->_errors, ...$exception->problems);

            // PrestaShop 8 displays only the last error of an upgrade, which is always its own.
            foreach ($exception->problems as $problem) {
                \PrestaShopLogger::addLog(sprintf('%s: %s', $this->name, $problem), 3, null, 'Module', (int) $this->id, true);
            }

            return false;
        }

        return true;
    }

    public function uninstall(): bool
    {
        try {
            $this->foundation()->installer($this->blueprint())->uninstall();
        } catch (InstallationFailed $exception) {
            array_push($this->_errors, ...$exception->problems);

            return false;
        }

        return (bool) parent::uninstall();
    }

    /**
     * Whether files of a newer version were uploaded, but the upgrade has not been run yet.
     *
     * Executes a query, so call it where the result is displayed, not in the constructor.
     */
    public function needsUpgrade(): bool
    {
        $installed = \Db::getInstance()->getValue(
            'SELECT `version` FROM `' . _DB_PREFIX_ . 'module` WHERE `name` = "' . pSQL((string) $this->name) . '"',
        );

        return is_string($installed) && $installed !== '' && version_compare($installed, (string) $this->version, '<');
    }
}
