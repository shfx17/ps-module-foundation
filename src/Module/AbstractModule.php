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

        try {
            $this->foundation()->installer($this->blueprint())->install();
        } catch (InstallationFailed $exception) {
            parent::uninstall();
            array_push($this->_errors, ...$exception->problems);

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
