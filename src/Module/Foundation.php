<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Module;

use Shfx17\PsModule\Foundation\Install\Application\Installer;
use Shfx17\PsModule\Foundation\Install\Application\Operation\CreateTab;
use Shfx17\PsModule\Foundation\Install\Application\Operation\CreateTable;
use Shfx17\PsModule\Foundation\Install\Application\Operation\RegisterHook;
use Shfx17\PsModule\Foundation\Install\Application\Operation\SeedSetting;
use Shfx17\PsModule\Foundation\Install\Domain\ModuleBlueprint;
use Shfx17\PsModule\Foundation\Install\Infrastructure\DbTableRepository;
use Shfx17\PsModule\Foundation\Install\Infrastructure\ModuleHookRegistry;
use Shfx17\PsModule\Foundation\Install\Infrastructure\PrestaShopTabRepository;
use Shfx17\PsModule\Foundation\Media\Application\ImageLibrary;
use Shfx17\PsModule\Foundation\Media\Infrastructure\GdImageProcessor;
use Shfx17\PsModule\Foundation\Media\Infrastructure\LocalImageStorage;
use Shfx17\PsModule\Foundation\Ordering\Application\PositionManager;
use Shfx17\PsModule\Foundation\Ordering\Infrastructure\DbPositionStore;
use Shfx17\PsModule\Foundation\Settings\Application\Settings;
use Shfx17\PsModule\Foundation\Settings\Application\SettingsWriter;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;
use Shfx17\PsModule\Foundation\Settings\Infrastructure\ConfigurationSettingsStore;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;
use Shfx17\PsModule\Foundation\Shared\Infrastructure\Database;
use Shfx17\PsModule\Foundation\Shared\Infrastructure\PrestaShopLanguages;

/**
 * Composition root: the only place that connects the application to PrestaShop.
 *
 * Services are wired by hand, because the Symfony container is not reliably available
 * while a module is being installed. Each one is created on first use.
 */
final class Foundation
{
    private readonly Languages $languages;
    private readonly SettingsStore $settingsStore;
    private readonly Database $database;
    private ?Settings $settings = null;
    private ?ImageLibrary $images = null;

    public function __construct(
        private readonly \Module $module,
        private readonly SettingsSchema $schema,
    ) {
        $this->languages = new PrestaShopLanguages();
        $this->settingsStore = new ConfigurationSettingsStore($this->languages);
        $this->database = new Database();
    }

    public function languages(): Languages
    {
        return $this->languages;
    }

    public function settings(): Settings
    {
        return $this->settings ??= new Settings($this->schema, $this->settingsStore, $this->languages);
    }

    public function settingsWriter(): SettingsWriter
    {
        return new SettingsWriter($this->schema, $this->settingsStore, $this->languages);
    }

    public function images(): ImageLibrary
    {
        return $this->images ??= new ImageLibrary(
            new GdImageProcessor(
                (int) \Configuration::get('PS_JPEG_QUALITY', null, null, null, 90),
                (int) \Configuration::get('PS_WEBP_QUALITY', null, null, null, 80),
                (int) \Configuration::get('PS_PNG_QUALITY', null, null, null, 7),
            ),
            new LocalImageStorage(
                _PS_IMG_DIR_ . 'modules/' . $this->module->name,
                _PS_IMG_ . 'modules/' . $this->module->name,
            ),
        );
    }

    public function positions(string $table, string $identifier): PositionManager
    {
        return new PositionManager(new DbPositionStore($this->database, $table, $identifier));
    }

    public function installer(ModuleBlueprint $blueprint): Installer
    {
        $tables = new DbTableRepository($this->database);
        $tabs = new PrestaShopTabRepository($this->languages);
        $hooks = new ModuleHookRegistry($this->module);
        $operations = [];

        foreach ($blueprint->tables as $table) {
            $operations[] = new CreateTable($tables, $table);
        }

        foreach ($this->schema->fields as $key => $field) {
            $operations[] = new SeedSetting($this->settingsStore, $this->languages, $key, $field);
        }

        foreach ($blueprint->tabs as $tab) {
            $operations[] = new CreateTab($tabs, $tab, (string) $this->module->name);
        }

        foreach ($blueprint->hooks as $hook) {
            $operations[] = new RegisterHook($hooks, $hook);
        }

        return new Installer(...$operations);
    }
}
